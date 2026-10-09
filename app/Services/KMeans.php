<?php

namespace App\Services;

use InvalidArgumentException;

class KMeans
{
    public const VERSION = 'php-lloyd-minmax-v1';

    public static function distance(array $a, array $b): float
    {
        return ($a[0] - $b[0]) ** 2 + ($a[1] - $b[1]) ** 2;
    }

    public static function analyze(array $rows, int $selected): array
    {
        $n = count($rows);
        if ($n < 3 || $n > 300) {
            throw new InvalidArgumentException('Dataset harus memiliki 3–300 baris layanan-bulan.');
        }
        foreach ($rows as $row) {
            if (! isset($row['frequency'],$row['volume']) || ! is_numeric($row['frequency']) || ! is_numeric($row['volume']) || ! is_finite((float) $row['volume']) || ! is_finite((float) $row['frequency']) || $row['frequency'] <= 0 || $row['volume'] <= 0) {
                throw new InvalidArgumentException('Frekuensi dan volume harus angka positif yang terbatas.');
            }
        }
        $points = array_map(fn ($r) => [(float) $r['frequency'], (float) $r['volume']], $rows);
        $mins = [min(array_column($points, 0)), min(array_column($points, 1))];
        $maxs = [max(array_column($points, 0)), max(array_column($points, 1))];
        $scaled = array_map(fn ($p) => array_map(fn ($j) => $maxs[$j] == $mins[$j] ? 0.0 : ($p[$j] - $mins[$j]) / ($maxs[$j] - $mins[$j]), [0, 1]), $points);
        $distinct = count(array_unique(array_map(fn ($p) => json_encode($p), $scaled)));
        $limit = min(6, $n - 1, $distinct);
        if ($selected < 2 || $selected > $limit) {
            throw new InvalidArgumentException('K harus 2 sampai '.$limit.'; data berbeda harus cukup. Data identik tidak bisa dikelompokkan.');
        }
        $candidates = [];
        $models = [];
        for ($k = 1; $k <= $limit; $k++) {
            $best = null;
            for ($seed = 0; $seed < min(10, $n); $seed++) {
                $centers = [$scaled[(int) floor($seed * $n / min(10, $n))]];
                while (count($centers) < $k) {
                    $far = -1;
                    $pick = 0;
                    foreach ($scaled as $i => $p) {
                        $d = min(array_map(fn ($c) => self::distance($p, $c), $centers));
                        if ($d > $far) {
                            $far = $d;
                            $pick = $i;
                        }
                    }$centers[] = $scaled[$pick];
                }
                $previous = [];
                $converged = false;
                for ($iteration = 1; $iteration <= 100; $iteration++) {
                    $labels = [];
                    $groups = array_fill(0, $k, []);
                    foreach ($scaled as $i => $p) {
                        $ds = array_map(fn ($c) => self::distance($p, $c), $centers);
                        $label = array_search(min($ds), $ds, true);
                        $labels[$i] = $label;
                        $groups[$label][] = $p;
                    }
                    if (in_array([], $groups, true)) {
                        break;
                    }
                    foreach ($groups as $j => $g) {
                        $centers[$j] = [array_sum(array_column($g, 0)) / count($g), array_sum(array_column($g, 1)) / count($g)];
                    }
                    if ($labels === $previous) {
                        $converged = true;
                        break;
                    }$previous = $labels;
                }
                if (! $converged) {
                    continue;
                }
                $sse = 0.0;
                foreach ($scaled as $i => $p) {
                    $sse += self::distance($p, $centers[$labels[$i]]);
                }
                if ($best === null || $sse < $best['sse']) {
                    $best = ['centers' => $centers, 'labels' => $labels, 'sse' => $sse, 'iterations' => $iteration];
                }
            }
            if ($best === null) {
                continue;
            }
            $best['silhouette'] = $k === 1 ? null : self::silhouette($scaled, $best['labels']);
            $models[$k] = $best;
            $candidates[] = ['k' => $k, 'sse' => $best['sse'], 'silhouette' => $best['silhouette'], 'iterations' => $best['iterations']];
        }
        if (! isset($models[$selected])) {
            throw new InvalidArgumentException('K yang dipilih tidak menghasilkan cluster penuh yang konvergen. Pilih K lain.');
        }
        $model = $models[$selected];
        $clusters = [];
        foreach ($model['centers'] as $j => $c) {
            $members = array_keys($model['labels'], $j, true);
            $clusters[] = ['cluster' => $j + 1, 'count' => count($members), 'frequency' => array_sum(array_map(fn ($i) => $points[$i][0], $members)) / count($members), 'volume' => array_sum(array_map(fn ($i) => $points[$i][1], $members)) / count($members), 'normalized' => $c];
        }
        foreach ($rows as $i => &$r) {
            $r['normalized'] = $scaled[$i];
            $r['cluster'] = $model['labels'][$i] + 1;
        }unset($r);

        return ['version' => self::VERSION, 'rows' => $rows, 'scaler' => ['min' => $mins, 'max' => $maxs], 'candidates' => $candidates, 'clusters' => $clusters, 'selected' => $selected, 'sse' => $model['sse'], 'silhouette' => $model['silhouette'], 'iterations' => $model['iterations']];
    }

    public static function silhouette(array $points, array $labels): float
    {
        $groups = [];
        foreach ($labels as $i => $l) {
            $groups[$l][] = $i;
        }$sum = 0;
        foreach ($points as $i => $p) {
            $own = $groups[$labels[$i]];
            if (count($own) === 1) {
                continue;
            }$a = 0;
            foreach ($own as $j) {
                if ($j !== $i) {
                    $a += sqrt(self::distance($p, $points[$j]));
                }
            }$a /= count($own) - 1;
            $b = INF;
            foreach ($groups as $l => $group) {
                if ($l === $labels[$i]) {
                    continue;
                }$d = 0;
                foreach ($group as $j) {
                    $d += sqrt(self::distance($p, $points[$j]));
                }$b = min($b, $d / count($group));
            }
            $sum += max($a, $b) > 0 ? ($b - $a) / max($a, $b) : 0;
        }

        return $sum / count($points);
    }
}
