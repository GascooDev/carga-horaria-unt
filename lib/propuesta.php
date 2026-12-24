<?php
declare(strict_types=1);
/*
 * Propuesta automática de horario.
 *
 * Ubica las horas pendientes de cada carga sin mover lo que ya está programado.
 * 1. Construcción: primero las sesiones con menos lugares posibles.
 * 2. Mejora: se retira una parte al azar y se vuelve a ubicar; se conserva el resultado si no empeora.
 *
 * Reglas obligatorias: docente, sección y aula libres; horas no disponibles y carga no lectiva del docente;
 * y que un mismo ciclo y sección no tenga dos clases a la vez (salvo dos laboratorios).
 * Preferencias (costo): pocos huecos, días equilibrados, horas preferidas, laboratorio en laboratorio.
 *
 * Nada se guarda aquí: el resultado se revisa y se asigna con las validaciones de siempre.
 */

final class GeneradorPropuesta
{
    private const BASE = 7 * 60;          // 07:00
    private const PASO = 30;              // cada bit = 30 minutos
    private const BITS = 32;              // hasta las 23:00

    /** @var array<string,array<int,int>> máscara de ocupación por recurso y día */
    private array $ocupado = [];
    /** @var array<string,array<int,list<int>>> máscaras individuales: dos laboratorios pueden compartir hora */
    private array $capas = [];
    /** @var array<string,array<int,int>> */
    private array $preferidas = [];
    /** @var array<string,array<int,int>> */
    private array $vetadas = [];
    /** @var array<string,true> recursos que intervienen en el costo */
    private array $relevantes = [];
    private array $sesiones = [];
    /** @var array<int,array> sesión => lugar */
    private array $puestos = [];
    /** @var array<int,array<int,int>> carga => día => número de sesiones */
    private array $cargaDia = [];

    public function __construct(private array $aulas, private array $dias, private int $desde, private int $hasta, int $semilla)
    {
        mt_srand($semilla);
    }

    private static function mascara(int $ini, int $fin): int
    {
        $a = max(0, intdiv($ini - self::BASE, self::PASO));
        $b = min(self::BITS, (int)ceil(($fin - self::BASE) / self::PASO));
        return $b > $a ? ((1 << ($b - $a)) - 1) << $a : 0;
    }

    /** Recursos que ocupa una clase; los de grupo distinguen laboratorios del resto. */
    private static function recursos(array $c): array
    {
        $r = ['d' . $c['codigo_docente'], 's' . $c['id_seccion']];
        if ($c['ciclo']) $r[] = ($c['tipo'] === 'LABORATORIO' ? 'l' : 'g') . $c['ciclo'] . '|' . $c['seccion'];
        return $r;
    }

    public function bloquearEvento(array $ev): void
    {
        $m = self::mascara(minutos_de($ev['inicio']), minutos_de($ev['fin']));
        $rec = self::recursos($ev);
        if ($ev['id_aula'] !== null) $rec[] = 'a' . $ev['id_aula'];
        foreach ($rec as $r) $this->marcar($r, $ev['dia'], $m);
        $this->cargaDia[$ev['id_carga']][$ev['dia']] = ($this->cargaDia[$ev['id_carga']][$ev['dia']] ?? 0) + 1;
    }

    public function disponibilidad(string $docente, int $dia, int $hora, string $estado): void
    {
        $m = self::mascara($hora * 60, ($hora + 1) * 60);
        if ($estado === 'NO_DISPONIBLE') $this->vetadas[$docente][$dia] = ($this->vetadas[$docente][$dia] ?? 0) | $m;
        else $this->preferidas[$docente][$dia] = ($this->preferidas[$docente][$dia] ?? 0) | $m;
    }

    /** Horas ocupadas por la carga no lectiva del docente. */
    public function noLectiva(array $b): void
    {
        $this->vetadas[$b['codigo_docente']][$b['dia']] = ($this->vetadas[$b['codigo_docente']][$b['dia']] ?? 0) | self::mascara(minutos_de($b['inicio']), minutos_de($b['fin']));
    }

    /** Divide las horas pendientes de una carga en sesiones de hasta $maxBloque horas. */
    public function agregarCarga(array $c, float $maxBloque): void
    {
        $min = (int)round(($c['horas'] - $c['programadas']) * 60 / self::PASO) * self::PASO;
        $tope = (int)round($maxBloque * 60);
        while ($min > 0) {
            // 3 h con bloques de hasta 2 h: 2 + 1. Se evita dejar medias horas sueltas.
            $dur = min($tope, $min);
            if ($min - $dur > 0 && $min - $dur < 60) $dur = $min - 60 >= 60 ? $min - 60 : $min;
            $this->sesiones[] = ['carga' => $c, 'min' => $dur, 'rec' => self::recursos($c)];
            $min -= $dur;
        }
        foreach (self::recursos($c) as $r) if ($r[0] !== 's') $this->relevantes[$r] = true;
    }

    private function marcar(string $r, int $dia, int $m): void
    {
        $this->capas[$r][$dia][] = $m;
        $this->ocupado[$r][$dia] = ($this->ocupado[$r][$dia] ?? 0) | $m;
    }

    private function liberar(string $r, int $dia, int $m): void
    {
        unset($this->capas[$r][$dia][array_search($m, $this->capas[$r][$dia], true)]);
        $this->ocupado[$r][$dia] = array_reduce($this->capas[$r][$dia], static fn($a, $b) => $a | $b, 0);
    }

    private function libreDocente(array $c, int $dia, int $m): bool
    {
        return !((($this->ocupado['d' . $c['codigo_docente']][$dia] ?? 0) | ($this->vetadas[$c['codigo_docente']][$dia] ?? 0)) & $m);
    }

    private function libreGrupo(array $c, int $dia, int $m): bool
    {
        if (($this->ocupado['s' . $c['id_seccion']][$dia] ?? 0) & $m) return false;
        if (!$c['ciclo']) return true;
        $k = $c['ciclo'] . '|' . $c['seccion'];
        if (($this->ocupado['g' . $k][$dia] ?? 0) & $m) return false;
        return $c['tipo'] === 'LABORATORIO' || !(($this->ocupado['l' . $k][$dia] ?? 0) & $m);
    }

    /** Costo de los huecos y del exceso de horas en un día. */
    private static function costoDia(int $m): float
    {
        if ($m === 0) return 0;
        $n = 0; $primero = -1; $ultimo = 0;
        for ($i = 0; $i < self::BITS; $i++) if ($m >> $i & 1) { $n++; if ($primero < 0) $primero = $i; $ultimo = $i; }
        $huecos = $ultimo - $primero + 1 - $n;
        return $huecos * 1.0 + max(0, $n - 12) * 3.0;   // más de 6 h en el día
    }

    /** @return array{0:?array,1:string,2:int} mejor lugar, motivo si no hay, y cantidad de lugares */
    private function mejorLugar(array $s, float $ruido): array
    {
        $c = $s['carga']; $mejor = null; $minCosto = INF; $n = 0;
        $hayDocente = false; $hayGrupo = false;
        $prefiere = $this->preferidas[$c['codigo_docente']] ?? [];
        foreach ($this->dias as $dia) {
            for ($ini = $this->desde; $ini + $s['min'] <= $this->hasta; $ini += 60) {
                $fin = $ini + $s['min']; $m = self::mascara($ini, $fin);
                if (!$this->libreDocente($c, $dia, $m)) continue;
                $hayDocente = true;
                if (!$this->libreGrupo($c, $dia, $m)) continue;
                $hayGrupo = true;
                $base = ($this->cargaDia[$c['id']][$dia] ?? 0) * 20.0;
                foreach ($s['rec'] as $r) {
                    if ($r[0] === 's') continue;
                    $act = $this->ocupado[$r][$dia] ?? 0;
                    $base += self::costoDia($act | $m) - self::costoDia($act);
                }
                if ($prefiere) $base += (($prefiere[$dia] ?? 0) & $m) === $m ? -6 : 4;
                if ($ini < 14 * 60 && $fin > 13 * 60) $base += 3;   // hora de almuerzo
                if ($fin > 20 * 60) $base += 3;
                if ($dia === 6) $base += 8;
                foreach ($this->aulas ?: [['id' => null, 'tipo' => $c['tipo'] === 'LABORATORIO' ? 'LABORATORIO' : 'AULA']] as $a) {
                    if ($a['id'] !== null && (($this->ocupado['a' . $a['id']][$dia] ?? 0) & $m)) continue;
                    $n++;
                    $lab = $a['tipo'] === 'LABORATORIO';
                    $costo = $base + ($c['tipo'] === 'LABORATORIO' ? ($lab ? 0 : 30) : ($lab ? 6 : 0));
                    if ($ruido > 0) $costo += mt_rand(0, 1000) / 1000 * $ruido;
                    if ($costo < $minCosto) { $minCosto = $costo; $mejor = ['dia' => $dia, 'ini' => $ini, 'fin' => $fin, 'aula' => $a['id'], 'm' => $m]; }
                }
            }
        }
        $motivo = !$hayDocente ? 'El docente no tiene un espacio libre de esa duración.'
            : (!$hayGrupo ? 'El docente y el grupo no coinciden en ninguna hora libre.' : 'No queda un aula libre en las horas posibles.');
        return [$mejor, $motivo, $n];
    }

    private function poner(int $i, array $l): void
    {
        foreach ($this->sesiones[$i]['rec'] as $r) $this->marcar($r, $l['dia'], $l['m']);
        if ($l['aula'] !== null) $this->marcar('a' . $l['aula'], $l['dia'], $l['m']);
        $id = $this->sesiones[$i]['carga']['id'];
        $this->cargaDia[$id][$l['dia']] = ($this->cargaDia[$id][$l['dia']] ?? 0) + 1;
        $this->puestos[$i] = $l;
    }

    private function quitar(int $i): void
    {
        $l = $this->puestos[$i];
        foreach ($this->sesiones[$i]['rec'] as $r) $this->liberar($r, $l['dia'], $l['m']);
        if ($l['aula'] !== null) $this->liberar('a' . $l['aula'], $l['dia'], $l['m']);
        $this->cargaDia[$this->sesiones[$i]['carga']['id']][$l['dia']]--;
        unset($this->puestos[$i]);
    }

    private function costoTotal(): float
    {
        $t = 0.0;
        foreach ($this->relevantes as $r => $_) foreach ($this->ocupado[$r] ?? [] as $m) $t += self::costoDia($m);
        foreach ($this->puestos as $i => $l) {
            $c = $this->sesiones[$i]['carga'];
            $t += max(0, $this->cargaDia[$c['id']][$l['dia']] - 1) * 10;
            $p = $this->preferidas[$c['codigo_docente']] ?? null;
            if ($p) $t += (($p[$l['dia']] ?? 0) & $l['m']) === $l['m'] ? -6 : 4;
            if ($l['ini'] < 14 * 60 && $l['fin'] > 13 * 60) $t += 3;
            if ($l['fin'] > 20 * 60) $t += 3;
            if ($l['dia'] === 6) $t += 8;
            $lab = $l['aula'] !== null && ($this->tipoAula($l['aula']) === 'LABORATORIO');
            if ($l['aula'] !== null) $t += $c['tipo'] === 'LABORATORIO' ? ($lab ? 0 : 30) : ($lab ? 6 : 0);
        }
        return $t;
    }

    private function tipoAula(int $id): string
    {
        foreach ($this->aulas as $a) if ($a['id'] === $id) return $a['tipo'];
        return 'AULA';
    }

    /** Ubica las sesiones indicadas; las más difíciles primero. */
    private function ubicar(array $pend, float $ruido): void
    {
        $dificultad = [];
        foreach ($pend as $i) $dificultad[$i] = $this->mejorLugar($this->sesiones[$i], 0)[2] - $this->sesiones[$i]['min'] / 60 + ($ruido > 0 ? mt_rand(0, 40) : 0);
        asort($dificultad);
        foreach (array_keys($dificultad) as $i) {
            [$l] = $this->mejorLugar($this->sesiones[$i], $ruido);
            if ($l) $this->poner($i, $l);
        }
    }

    /** @return array{puestos:list<array>,sin_lugar:list<array>} */
    public function resolver(float $segundos): array
    {
        $limite = microtime(true) + $segundos;
        $total = count($this->sesiones);
        $this->ubicar(array_keys($this->sesiones), 0);
        $mejor = [$total - count($this->puestos), $this->costoTotal()];
        for ($vuelta = 0; $total > 1 && $vuelta < 600 && microtime(true) < $limite; $vuelta++) {
            $antes = $this->puestos;
            if ($antes) {
                $n = max(1, (int)ceil(count($antes) * mt_rand(10, 35) / 100));
                foreach ((array)array_rand($antes, min($n, count($antes))) as $i) $this->quitar($i);
            }
            $this->ubicar(array_values(array_diff(array_keys($this->sesiones), array_keys($this->puestos))), 3.0);
            $nuevo = [$total - count($this->puestos), $this->costoTotal()];
            if ($nuevo <= $mejor) { $mejor = $nuevo; continue; }
            foreach (array_keys($this->puestos) as $i) $this->quitar($i);
            foreach ($antes as $i => $l) $this->poner($i, $l);
        }
        $res = ['puestos' => [], 'sin_lugar' => []];
        foreach ($this->sesiones as $i => $s) {
            if (isset($this->puestos[$i])) $res['puestos'][] = ['carga' => $s['carga']] + $this->puestos[$i];
            else $res['sin_lugar'][] = ['carga' => $s['carga'], 'horas' => $s['min'] / 60, 'motivo' => $this->mejorLugar($s, 0)[1]];
        }
        usort($res['puestos'], static fn($a, $b) => [$a['dia'], $a['ini']] <=> [$b['dia'], $b['ini']]);
        return $res;
    }
}

/**
 * @param array{cargas?:list<int>,sabado?:bool,desde?:string,hasta?:string,max_bloque?:float,semilla?:int} $opc
 */
function proponer_horario(PDO $db, int $periodo, array $opc, float $segundos = 1.5): array
{
    $desde = minutos_de(parse_hora($opc['desde'] ?? '07:00') ?? '07:00');
    $hasta = minutos_de(parse_hora($opc['hasta'] ?? '20:00') ?? '20:00');
    if ($desde < 420 || $hasta > 1380 || $hasta - $desde < 60) throw new InvalidArgumentException('Elige un rango de horas entre 07:00 y 23:00.');
    $max = (float)($opc['max_bloque'] ?? 2);
    if ($max < 1 || $max > 5) throw new InvalidArgumentException('La duración máxima debe estar entre 1 y 5 horas.');

    $pedidas = isset($opc['cargas']) ? array_flip(array_map('intval', $opc['cargas'])) : null;
    $cargas = array_values(array_filter(cargas_periodo($db, $periodo), static fn($c) =>
        in_array($c['avance'], ['SIN_HORARIO', 'PARCIAL'], true) && ($pedidas === null || isset($pedidas[$c['id']]))));
    if (!$cargas) throw new InvalidArgumentException('No hay cargas con horas por ubicar.');

    $aulas = array_map(static fn($a) => ['id' => (int)$a['id_aula'], 'tipo' => $a['tipo'], 'codigo' => $a['codigo_aula']],
        $db->query('SELECT id_aula, tipo, codigo_aula FROM aula WHERE activa = 1 ORDER BY codigo_aula')->fetchAll());
    $codigos = array_column($aulas, 'codigo', 'id');

    $gen = new GeneradorPropuesta($aulas, empty($opc['sabado']) ? [1, 2, 3, 4, 5] : [1, 2, 3, 4, 5, 6], $desde, $hasta, (int)($opc['semilla'] ?? 1));
    foreach (eventos_periodo($db, $periodo) as $ev) $gen->bloquearEvento($ev);
    $q = $db->prepare('SELECT codigo_docente, dia_semana, hora, estado FROM disponibilidad_docente WHERE id_periodo = ?');
    $q->execute([$periodo]);
    foreach ($q as $d) $gen->disponibilidad($d['codigo_docente'], (int)$d['dia_semana'], (int)$d['hora'], $d['estado']);
    foreach (bloques_no_lectivos($db, $periodo) as $b) $gen->noLectiva($b);
    foreach ($cargas as $c) $gen->agregarCarga($c, $max);

    $r = $gen->resolver($segundos);
    $hhmm = static fn(int $m) => sprintf('%02d:%02d', intdiv($m, 60), $m % 60);
    return [
        'bloques' => array_map(static fn($p) => [
            'id_carga' => $p['carga']['id'], 'dia' => $p['dia'], 'inicio' => $hhmm($p['ini']), 'fin' => $hhmm($p['fin']),
            'id_aula' => $p['aula'], 'aula' => $p['aula'] !== null ? $codigos[$p['aula']] : null,
        ], $r['puestos']),
        'sin_lugar' => array_map(static fn($s) => ['id_carga' => $s['carga']['id'], 'horas' => $s['horas'], 'motivo' => $s['motivo']], $r['sin_lugar']),
        'aulas' => count($aulas),
    ];
}
