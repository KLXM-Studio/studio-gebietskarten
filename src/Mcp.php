<?php
// SPDX-License-Identifier: MIT
// KLXM Studio – Gebietskarten. Copyright (C) 2026 KLXM and contributors (see LICENSE)
declare(strict_types=1);

namespace Klxm\Gebietskarten;

use Core\Api\ApiError;
use Core\Data\Entries;
use Klxm\Gebietskarten\Gebietskarten as G;

/**
 * MCP-Werkzeuge (Core\Extension::mcpTool): Karten und Gebiete lesen, Flächen (Länder, Kreise, Gemeinden) per Name oder
 * amtlichem Schlüssel (AGS) finden, Karten und Gebiete anlegen, Flächen Gebieten zuordnen – bei Karten aus einer Datentabelle
 * in das Flächen-Feld der Einträge (EntryAssign: Rechte, Versionen und Protokoll des Cores; auch Entwürfe).
 * Namen werden wie im Flächen-Feld aufgelöst (Bound::resolve, „Kreis Wesel“ = „Wesel“); mehrdeutige Namen (z. B. „Neustadt“)
 * meldet das Werkzeug mit Kandidaten statt zu raten.
 */
final class Mcp
{
    /** @return list<array> Definitionen für Extension::mcpTool */
    public static function tools(): array
    {
        $str = fn(string $d, array $x = []) => ['type' => 'string', 'description' => $d] + $x;
        $int = fn(string $d) => ['type' => 'integer', 'description' => $d];
        $units = ['type' => 'array', 'items' => ['type' => 'string'], 'description' => 'Flächen als Namen („Wesel“, „Kreis Kleve“, „Alpen“) oder amtliche Schlüssel (AGS, z. B. 05170, 05170004)'];
        return [
            ['name' => 'list_area_maps', 'title' => 'Gebietskarten', 'group' => 'data', 'perm' => G::PERM,
                'description' => 'Alle Gebietskarten mit Ebene (laender|kreise|gemeinden), Ausschnitt (Länder-Schlüssel), Quelle (own = Gebiete hier gepflegt, table = Gebiete sind Einträge einer Datentabelle, Feld units_field enthält die Flächen) und Gebieten (id, name, Anzahl Flächen). Einstieg vor allen anderen Gebietskarten-Werkzeugen.',
                'examples' => ['Welche Gebietskarten gibt es und welche Gebiete haben sie?'],
                'run' => fn(array $a): array => self::listMaps()],
            ['name' => 'get_area_map', 'title' => 'Gebietskarte im Detail', 'group' => 'data', 'perm' => G::PERM,
                'description' => 'Eine Gebietskarte mit allen Gebieten und ihren Flächen (ags, name) sowie der Zahl nicht zugeordneter Flächen. Bei Quelle table: Gebiet = Eintrag (entry {table, id}).',
                'input' => ['map' => $int('ID der Karte (list_area_maps)'), 'unassigned' => ['type' => 'boolean', 'description' => 'auch die Liste der nicht zugeordneten Flächen']],
                'required' => ['map'],
                'run' => fn(array $a): array => self::getMap((int) $a['map'], !empty($a['unassigned']))],
            ['name' => 'find_area_units', 'title' => 'Flächen suchen (Gemeinden, Kreise)', 'group' => 'data', 'perm' => G::PERM,
                'description' => 'Flächen der Karte finden: names (Liste) löst Namen bzw. Schlüssel genau auf – mehrdeutige Namen kommen mit Kandidaten (ags, name, Kreis) zurück; query sucht Teilwörter (höchstens 50 Treffer). Ergebnis zeigt auch, zu welchem Gebiet eine Fläche schon gehört.',
                'input' => ['map' => $int('ID der Karte'), 'names' => $units, 'query' => $str('Teil eines Namens, z. B. „Kamp“')],
                'required' => ['map'],
                'run' => fn(array $a): array => self::findUnits((int) $a['map'], (array) ($a['names'] ?? []), (string) ($a['query'] ?? ''))],
            ['name' => 'create_area_map', 'title' => 'Gebietskarte anlegen', 'group' => 'data', 'perm' => G::PERM, 'write' => true,
                'description' => 'Neue Gebietskarte: title, level (laender|kreise|gemeinden; Gemeinden brauchen nachgeladene Kartendaten), scope (Länder-Schlüssel, z. B. ["05"] = NRW; leer = ganz Deutschland), source own (Gebiete hier pflegen) oder table (Gebiete = Einträge der Tabelle table, Flächen im Feld units_field – Mehrfachauswahl, Text oder Textfeld; Name aus name_field, sonst Titel des Eintrags).',
                'input' => ['title' => $str('Titel der Karte'), 'level' => $str('laender | kreise | gemeinden', ['enum' => ['laender', 'kreise', 'gemeinden']]),
                    'scope' => ['type' => 'array', 'items' => ['type' => 'string'], 'description' => 'Länder-Schlüssel (01 … 16)'],
                    'source' => $str('own (Standard) | table', ['enum' => ['own', 'table']]), 'table' => $str('Datentabelle (Handle) bei source table'),
                    'units_field' => $str('Feld der Tabelle mit den Flächen'), 'name_field' => $str('Feld mit dem Namen (optional)')],
                'required' => ['title', 'level'],
                'examples' => ['Leg eine Karte „Hegeringe NRW“ auf Gemeinde-Ebene für NRW an, Gebiete aus der Tabelle hegeringe.'],
                'run' => fn(array $a): array => self::createMap($a)],
            ['name' => 'save_area_region', 'title' => 'Gebiet anlegen oder ändern', 'group' => 'data', 'perm' => G::PERM, 'write' => true,
                'description' => 'Gebiet einer eigenen Karte (Quelle own) anlegen (ohne region) oder ändern: name, color (Token wie accent oder #RRGGBB), link (page:ID, entry:tabelle:ID, /pfad, https://…), text (Infotext, einfaches HTML), contact, units (setzt die Flächen vollständig; Flächen anderer Gebiete wechseln hierher). Bei Karten aus einer Datentabelle stattdessen den Eintrag anlegen (create_entry) und assign_area_units nutzen.',
                'input' => ['map' => $int('ID der Karte'), 'region' => $int('ID des Gebiets (leer = neu)'), 'name' => $str('Name'), 'color' => $str('Farbe'),
                    'link' => $str('Link'), 'text' => $str('Infotext'), 'contact' => $str('Kontakt (mehrzeilig)'), 'units' => $units],
                'required' => ['map'],
                'run' => fn(array $a): array => self::saveRegion($a)],
            ['name' => 'assign_area_units', 'title' => 'Flächen Gebieten zuordnen', 'group' => 'data', 'perm' => G::PERM, 'write' => true,
                'description' => 'Flächen (Gemeinden, Kreise) Gebieten zuordnen – bei Karten aus einer Datentabelle schreibt es das Flächen-Feld der Einträge (Version mit Notiz, auch Entwürfe). assignments: Liste aus {region: Gebiets- bzw. Eintrags-ID, units: Namen oder AGS, mode: add (Standard) | set (genau diese) | remove}. Eine Fläche gehört immer nur einem Gebiet: hinzugefügte Flächen verlassen ihr bisheriges Gebiet. Mehrdeutige oder unbekannte Namen → nichts wird gespeichert, Rückmeldung mit Kandidaten.',
                'input' => ['map' => $int('ID der Karte'), 'assignments' => ['type' => 'array', 'description' => 'Zuordnungen', 'items' => ['type' => 'object', 'additionalProperties' => true,
                    'properties' => ['region' => ['type' => 'integer'], 'units' => $units, 'mode' => ['type' => 'string', 'enum' => ['add', 'set', 'remove']]]]]],
                'required' => ['map', 'assignments'],
                'examples' => ['Ordne der Kreisgruppe Wesel die Gemeinden Alpen, Hamminkeln und Xanten zu.'],
                'run' => fn(array $a): array => self::assign((int) $a['map'], (array) $a['assignments'])],
            ['name' => 'set_area_colors', 'title' => 'Farben einer Gebietskarte', 'group' => 'data', 'perm' => G::PERM, 'write' => true,
                'description' => 'Farben setzen (Reiter „Farben“): regions = Liste {region: Gebiets- bzw. Eintrags-ID, color: "auto" | Kit-Farbe (accent, accent-soft, accent-deep, surface, muted) | Palette p1–p12 | #RRGGBB, dark: #RRGGBB (optional, sonst automatisch)} – bei Datentabellen nur auto oder #RRGGBB (im Farbfeld des Eintrags bzw. ohne Farbfeld in der Karte); units = Liste {unit: Name oder AGS, color: #RRGGBB oder null zum Entfernen, dark} für einzelne Flächen (gehen vor der Gebietsfarbe); palette: default | accent (automatische Farben). Antwort: wirksame Farben hell/dunkel.',
                'input' => ['map' => $int('ID der Karte'), 'regions' => ['type' => 'array', 'items' => ['type' => 'object', 'additionalProperties' => true], 'description' => 'Farben der Gebiete'],
                    'units' => ['type' => 'array', 'items' => ['type' => 'object', 'additionalProperties' => true], 'description' => 'Farben einzelner Flächen'],
                    'palette' => $str('default | accent', ['enum' => ['default', 'accent']])],
                'required' => ['map'],
                'examples' => ['Färbe das Gebiet Ruhrgebiet in #c0392b und hebe Münster gelb hervor.'],
                'run' => fn(array $a): array => self::setColors((int) $a['map'], (array) ($a['regions'] ?? []), (array) ($a['units'] ?? []), isset($a['palette']) ? (string) $a['palette'] : null)],
            ['name' => 'set_area_look', 'title' => 'Aussehen einer Gebietskarte', 'group' => 'data', 'perm' => G::PERM, 'write' => true,
                'description' => 'Aussehen setzen (Reiter „Aussehen und Namen“), nur angegebene Werte ändern sich: fit (scope = ganze Karte | regions = nur die Gebiete), rest (all = alle Flächen ohne Gebiet grau | gaps = nur umschlossene Lücken | none), names (always | hover = nur beim Überfahren | none), edge_px (Rand der Gebiete 0–6, Schritt 0,2), inner_lines (bool), inner_px (Grenzen innerhalb 0–6), rest_color/edge_color/inner_color (Farbe der Flächen ohne Gebiet, des Rands, der Grenzen innerhalb: auto | bg | surface | line | muted | ink | accent-soft | accent | accent-deep | #RRGGBB; …_dark: #RRGGBB im Dunkeln oder auto), hover (none | subtle | lift), shadow (bool), list (Liste unter der Karte, bool), label_size (auto|s|m|l), label_style (auto|kit|dark|light|tag|pill-light|pill-dark), label_caps (bool).',
                'input' => ['map' => $int('ID der Karte'), 'fit' => $str('scope | regions'), 'rest' => $str('all | gaps | none'), 'names' => $str('always | hover | none'),
                    'edge_px' => ['type' => 'number'], 'inner_lines' => ['type' => 'boolean'], 'inner_px' => ['type' => 'number'], 'hover' => $str('none | subtle | lift'),
                    'rest_color' => $str('Farbe der Flächen ohne Gebiet'), 'rest_color_dark' => $str('im Dunkeln'), 'edge_color' => $str('Farbe des Rands'), 'edge_color_dark' => $str('im Dunkeln'),
                    'inner_color' => $str('Farbe der Grenzen innerhalb'), 'inner_color_dark' => $str('im Dunkeln'),
                    'shadow' => ['type' => 'boolean'], 'list' => ['type' => 'boolean'], 'label_size' => $str('auto | s | m | l'), 'label_style' => $str('Stil der Namen'), 'label_caps' => ['type' => 'boolean']],
                'required' => ['map'],
                'examples' => ['Schneide die Karte auf die Gebiete zu, zeig die Namen nur beim Überfahren und mach den Rand 2 px stark.'],
                'run' => fn(array $a): array => self::setLook((int) $a['map'], $a)],
            ['name' => 'delete_area_region', 'title' => 'Gebiet löschen', 'group' => 'data', 'perm' => G::PERM, 'write' => true, 'destructive' => true,
                'description' => 'Gebiet einer eigenen Karte (Quelle own) löschen; seine Flächen sind danach nicht zugeordnet.',
                'input' => ['map' => $int('ID der Karte'), 'region' => $int('ID des Gebiets')], 'required' => ['map', 'region'],
                'run' => fn(array $a): array => self::deleteRegion((int) $a['map'], (int) $a['region'])],
        ];
    }

    // ------------------------------------------------------------------ Lesen

    private static function guard(): void
    {
        if (!G::on()) throw new ApiError(404, 'Gebietskarten sind auf dieser Website abgeschaltet.');
        if (!can(G::PERM)) throw new ApiError(403, 'Dem Konto fehlt das Recht „Gebietskarten bearbeiten“.');
    }

    private static function map(int $id): array
    {
        self::guard();
        return Repo::map($id) ?? throw new ApiError(404, 'Gebietskarte ' . $id . ' nicht gefunden (list_area_maps).');
    }

    private static function mapInfo(array $m): array
    {
        $t = $m['source'] === 'table' ? Bound::table($m) : null;
        return ['id' => $m['id'], 'title' => (string) $m['title'], 'level' => $m['level'], 'scope' => $m['scope'], 'source' => $m['source'],
            'table' => $t['handle'] ?? null, 'units_field' => $m['source'] === 'table' ? (string) ($m['binding']['units'] ?? '') : null,
            'admin_url' => url(G::ADMIN . '/' . $m['id'])];
    }

    /** @return array{units: array<string, array>, owner: array<string, string>, regions: list<array>, unitsOf: array<string, list<string>>} */
    private static function state(array $m): array
    {
        $regions = Bound::regionsOf($m);
        $units = Bases::units($m['base'], $m['level'], $m['scope'])['units'];
        $geo = Render::geometry($m, $regions);
        return ['units' => $units, 'owner' => (array) $geo['owner'], 'regions' => $regions, 'unitsOf' => (array) $geo['unitsOf']];
    }

    private static function listMaps(): array
    {
        self::guard();
        $out = [];
        foreach (Repo::maps() as $m) {
            $regions = [];
            foreach (Bound::regionsOf($m) as $r) {
                $regions[] = ['id' => $r['id'], 'name' => $r['name'], 'units' => count($r['units'] ?: ($r['raw'] ?? []))];
            }
            $out[] = self::mapInfo($m) + ['regions' => $regions];
        }
        return ['maps' => $out];
    }

    private static function getMap(int $id, bool $unassigned): array
    {
        $m = self::map($id);
        $s = self::state($m);
        $regions = [];
        foreach ($s['regions'] as $r) {
            $list = array_map(fn($u) => ['ags' => $u, 'name' => (string) ($s['units'][$u]['name'] ?? $u)], $s['unitsOf'][$r['key']] ?? []);
            $regions[] = ['id' => $r['id'], 'name' => $r['name'], 'color' => ($r['color'] ?? '') !== '' ? $r['color'] : 'auto', 'link' => $r['link'] ?? '', 'entry' => $r['entry'] ?? null,
                'draft' => !empty($r['draft']), 'units' => $list];
        }
        $free = array_values(array_diff(array_keys($s['units']), array_keys($s['owner'])));
        $out = self::mapInfo($m) + ['regions' => $regions, 'units_total' => count($s['units']), 'unassigned_count' => count($free),
            'unit_colors' => array_map(fn($u, $v) => ['ags' => (string) $u, 'name' => (string) ($s['units'][(string) $u]['name'] ?? $u), 'color' => $v['c'], 'dark' => $v['d'] ?: null], array_keys($m['paint']['u']), $m['paint']['u']),
            'look' => self::lookOf($m)];
        if ($unassigned) $out['unassigned'] = array_map(fn($u) => ['ags' => $u, 'name' => (string) $s['units'][$u]['name']], array_slice($free, 0, 500));
        return $out;
    }

    /** Kreis-Namen für Rückfragen (Gemeinde-Ebene: Feld k = Kreisschlüssel) */
    private static function kreise(array $m): array
    {
        if ($m['level'] !== 'gemeinden') return [];
        static $memo = [];
        $k = implode(',', $m['scope']);
        return $memo[$k] ??= array_map(fn($u) => (string) $u['name'], Bases::units($m['base'], 'kreise', $m['scope'])['units']);
    }

    private static function unitView(array $u, array $m, array $s, array $regionNames): array
    {
        $kreise = self::kreise($m);
        $own = $s['owner'][$u['id']] ?? null;
        return array_filter(['ags' => (string) $u['id'], 'name' => (string) $u['name'], 'kreis' => $kreise[(string) ($u['k'] ?? '')] ?? null,
            'region' => $own !== null ? ($regionNames[$own] ?? $own) : null], fn($v) => $v !== null);
    }

    /**
     * Werte genau auflösen: je Wert eine Fläche – sonst unbekannt oder mehrdeutig (mit Kandidaten).
     * @return array{ids: list<string>, missing: list<string>, ambiguous: array<string, list<array>>}
     */
    private static function resolve(array $values, array $m, array $s): array
    {
        $names = [];
        foreach ($s['regions'] as $r) $names[$r['key']] = $r['name'];
        $ids = $missing = $amb = [];
        foreach ($values as $v) {
            $v = trim((string) $v);
            if ($v === '') continue;
            [$hit, $miss] = Bound::resolve([$v], $s['units']);
            if ($miss || !$hit) { $missing[] = $v; continue; }
            if (count($hit) > 1) { $amb[$v] = array_map(fn($id) => self::unitView($s['units'][$id], $m, $s, $names), $hit); continue; }
            $ids[$hit[0]] = true;
        }
        return ['ids' => array_map('strval', array_keys($ids)), 'missing' => $missing, 'ambiguous' => $amb];
    }

    private static function findUnits(int $id, array $names, string $query): array
    {
        $m = self::map($id);
        $s = self::state($m);
        $regionNames = [];
        foreach ($s['regions'] as $r) $regionNames[$r['key']] = $r['name'];
        $out = ['map' => $m['id'], 'level' => $m['level']];
        if ($names) {
            $res = self::resolve($names, $m, $s);
            $out['found'] = array_map(fn($u) => self::unitView($s['units'][$u], $m, $s, $regionNames), $res['ids']);
            if ($res['missing']) $out['not_found'] = $res['missing'];
            if ($res['ambiguous']) $out['ambiguous'] = $res['ambiguous'];
        }
        $q = Bound::norm($query);
        if ($q !== '') {
            $hits = [];
            foreach ($s['units'] as $u) {
                if (str_contains(Bound::norm((string) $u['name']), $q) || str_starts_with((string) $u['id'], $query)) $hits[] = self::unitView($u, $m, $s, $regionNames);
                if (count($hits) >= 50) break;
            }
            $out['matches'] = $hits;
        }
        if (!$names && $q === '') throw new ApiError(422, 'names oder query angeben.');
        return $out;
    }

    // ------------------------------------------------------------------ Schreiben

    private static function createMap(array $a): array
    {
        self::guard();
        $level = (string) ($a['level'] ?? '');
        if (!Bases::valid('de', $level)) throw new ApiError(422, 'level: laender, kreise oder gemeinden.');
        $source = ($a['source'] ?? 'own') === 'table' ? 'table' : 'own';
        $binding = [];
        if ($source === 'table') {
            $t = \Core\Data\Tables::find((string) ($a['table'] ?? '')) ?? throw new ApiError(422, 'Datentabelle „' . ($a['table'] ?? '') . '“ nicht gefunden.');
            $fields = array_column(\Core\Data\Tables::dataFields($t['fields']), null, 'name');
            $uf = (string) ($a['units_field'] ?? '');
            if (!isset($fields[$uf]) || !in_array($fields[$uf]['type'] ?? '', EntryAssign::TYPES, true)) {
                throw new ApiError(422, 'units_field: Feld der Tabelle vom Typ Mehrfachauswahl, Text oder Textfeld (vorhanden: ' . implode(', ', array_keys($fields)) . ').');
            }
            $binding = ['table' => $t['handle'], 'units' => $uf, 'name' => isset($fields[(string) ($a['name_field'] ?? '')]) ? (string) $a['name_field'] : ''];
        }
        $id = Repo::saveMap(null, ['title' => (string) ($a['title'] ?? ''), 'base' => 'de', 'level' => $level, 'scope' => (array) ($a['scope'] ?? []),
            'source' => $source, 'binding' => $binding, 'options' => Repo::OPTIONS]);
        $m = (array) Repo::map($id);
        $miss = [];
        Bases::files($m['base'], $m['level'], $m['scope'], $miss);
        return ['id' => $id, 'map' => self::mapInfo($m)] + ($miss ? ['warning' => 'Kartendaten der Gemeinden fehlen für ' . implode(', ', $miss) . ' – unter Gebietskarten → Kartendaten nachladen.'] : []);
    }

    private static function saveRegion(array $a): array
    {
        $m = self::map((int) $a['map']);
        if ($m['source'] === 'table') throw new ApiError(422, 'Diese Karte nimmt ihre Gebiete aus der Tabelle „' . ($m['binding']['table'] ?? '') . '“: Eintrag anlegen (create_entry) bzw. ändern und Flächen mit assign_area_units zuordnen.');
        $rid = (int) ($a['region'] ?? 0);
        $old = $rid ? Repo::region($rid) : null;
        if ($rid && (!$old || $old['map_id'] !== $m['id'])) throw new ApiError(404, 'Gebiet ' . $rid . ' gehört nicht zu dieser Karte.');
        $in = $old ? ['name' => $old['name'], 'color' => $old['color'], 'color_dark' => $old['color_dark'], 'link' => $old['link'], 'text' => $old['text'],
            'media_id' => $old['media_id'], 'contact' => $old['contact'], 'units' => $old['units']] : [];
        foreach (['name', 'color', 'link', 'text', 'contact'] as $k) if (isset($a[$k])) $in[$k] = (string) $a[$k];
        if (isset($a['link']) && $in['link'] !== '') {
            [$vals, $errs] = \Core\Fields::sanitize([['name' => 'link', 'type' => 'link']], ['link' => $in['link']]);
            if (isset($errs['link'])) throw new ApiError(422, 'link: ' . implode(' ', (array) $errs['link']));
            $in['link'] = (string) $vals['link'];
        }
        if (isset($a['units'])) {
            $s = self::state($m);
            $res = self::resolve((array) $a['units'], $m, $s);
            self::failOn($res);
            $in['units'] = $res['ids'];
        }
        $id = Repo::saveRegion($m['id'], $rid ?: null, $in);
        $r = (array) Repo::region($id);
        return ['id' => $id, 'name' => $r['name'], 'units' => count($r['units']), 'admin_url' => url(G::ADMIN . '/' . $m['id'] . '?gebiet=' . $id)];
    }

    private static function failOn(array $res): void
    {
        if (!$res['missing'] && !$res['ambiguous']) return;
        $msg = [];
        if ($res['missing']) $msg[] = 'Unbekannt: ' . implode(', ', $res['missing']) . ' (find_area_units mit query hilft).';
        foreach ($res['ambiguous'] as $v => $c) {
            $msg[] = '„' . $v . '“ ist mehrdeutig: ' . implode('; ', array_map(fn($u) => $u['name'] . ' (' . $u['ags'] . (isset($u['kreis']) ? ', ' . $u['kreis'] : '') . ')', $c)) . ' – bitte den Schlüssel (AGS) angeben.';
        }
        throw new ApiError(422, 'Nichts gespeichert. ' . implode(' ', $msg));
    }

    private static function assign(int $id, array $assignments): array
    {
        $m = self::map($id);
        $s = self::state($m);
        $byKey = [];
        foreach ($s['regions'] as $r) $byKey[$r['id']] = $r;
        $t = $m['source'] === 'table' ? Bound::table($m) : null;
        if ($m['source'] === 'table' && !$t) throw new ApiError(422, 'Die Datentabelle der Karte fehlt.');
        // Ausgangslage: Flächen je Gebiet, wie die Karte sie zeigt
        $lists = [];
        foreach ($s['regions'] as $r) $lists[$r['id']] = $s['unitsOf'][$r['key']] ?? [];
        $drafts = [];
        $touched = [];
        foreach ($assignments as $i => $as) {
            $rid = (int) ($as['region'] ?? $as['entry'] ?? 0);
            if (!isset($byKey[$rid])) {
                // Karte aus einer Tabelle: auch Einträge, die (noch) kein Gebiet sind – Entwürfe
                if ($t && $rid > 0 && Entries::find($t, $rid)) {
                    $drafts[] = $rid;
                    $lists[$rid] ??= [];
                } else {
                    throw new ApiError(404, 'Zuordnung ' . ($i + 1) . ': Gebiet bzw. Eintrag ' . $rid . ' gehört nicht zu dieser Karte (get_area_map).');
                }
            }
            $res = self::resolve((array) ($as['units'] ?? []), $m, $s);
            self::failOn($res);
            $mode = in_array($as['mode'] ?? 'add', ['add', 'set', 'remove'], true) ? (string) ($as['mode'] ?? 'add') : 'add';
            if ($mode === 'remove') {
                $lists[$rid] = array_values(array_diff($lists[$rid], $res['ids']));
            } else {
                // eine Fläche gehört genau einem Gebiet: aus allen anderen nehmen
                foreach ($lists as $other => $l) if ($other !== $rid) {
                    $left = array_values(array_diff($l, $res['ids']));
                    if (count($left) !== count($l)) { $lists[$other] = $left; $touched[$other] = true; }
                }
                $lists[$rid] = $mode === 'set' ? $res['ids'] : array_values(array_unique(array_merge($lists[$rid], $res['ids'])));
            }
            $touched[$rid] = true;
        }
        if ($t) {
            $res = EntryAssign::save($m, array_intersect_key($lists, $touched), $drafts);
            if ($res['errors']) throw new ApiError(422, ($res['saved'] ? $res['saved'] . ' Einträge gespeichert, ' : '') . 'nicht gespeichert: ' . implode(' · ', $res['errors']));
            $saved = $res['saved'];
        } else {
            Repo::saveAssignment($m['id'], $lists);
            $saved = count($touched);
        }
        $after = self::getMap($m['id'], false);
        $changed = array_values(array_filter($after['regions'], fn($r) => isset($touched[$r['id']])));
        foreach ($drafts as $d) {
            if (!array_filter($changed, fn($r) => $r['id'] === $d)) $changed[] = ['id' => $d, 'name' => Entries::title($t, (array) Entries::find($t, $d)), 'entry' => ['table' => $t['handle'], 'id' => $d],
                'note' => 'Entwurf – erscheint auf der Karte, sobald der Eintrag veröffentlicht ist', 'units' => array_map(fn($u) => ['ags' => $u, 'name' => (string) ($s['units'][$u]['name'] ?? $u)], $lists[$d])];
        }
        return ['ok' => true, 'saved' => $saved, 'regions' => $changed, 'unassigned_count' => $after['unassigned_count']];
    }

    /** Aussehen in der Sprache der Werkzeuge */
    private static function lookOf(array $m): array
    {
        $o = $m['options'];
        return ['fit' => $o['fit'], 'rest' => $o['rest'] ? 'all' : (!empty($o['gaps']) ? 'gaps' : 'none'), 'names' => !$o['labels'] ? 'none' : ($o['names'] ?? 'always'),
            'edge_px' => round((int) $o['edge'] * 0.2, 1), 'inner_lines' => (bool) $o['lines'], 'inner_px' => round((int) $o['lines_w'] * 0.2, 1), 'hover' => $o['hover'],
            'shadow' => (bool) $o['shadow'], 'list' => (bool) $o['list'], 'label_size' => $o['label_size'], 'label_style' => $o['label_style'], 'label_caps' => (bool) $o['label_caps'],
            'palette' => $o['palette'], 'rest_color' => $o['rest_c'] ?: 'auto', 'rest_color_dark' => $o['rest_d'] ?: null, 'edge_color' => $o['edge_c'] ?: 'auto', 'edge_color_dark' => $o['edge_d'] ?: null,
            'inner_color' => $o['lines_c'] ?: 'auto', 'inner_color_dark' => $o['lines_d'] ?: null];
    }

    private static function setLook(int $id, array $a): array
    {
        $m = self::map($id);
        $in = [];
        if (isset($a['fit'])) $in['fit'] = (string) $a['fit'];
        if (isset($a['rest'])) $in['restmode'] = (string) $a['rest'];
        if (isset($a['names'])) $in['namesmode'] = (string) $a['names'];
        if (isset($a['edge_px'])) $in['edge'] = (float) $a['edge_px'] / 0.2;
        if (isset($a['inner_px'])) $in['lines_w'] = (float) $a['inner_px'] / 0.2;
        foreach (['inner_lines' => 'lines', 'shadow' => 'shadow', 'list' => 'list', 'label_caps' => 'label_caps', 'hover' => 'hover', 'label_size' => 'label_size', 'label_style' => 'label_style'] as $k => $opt) {
            if (array_key_exists($k, $a)) $in[$opt] = $a[$k];
        }
        // Grundkarte und Linien: auto, Kitfarbe oder #RRGGBB
        foreach (['rest' => 'rest', 'edge' => 'edge', 'inner' => 'lines'] as $k => $part) {
            foreach (['_color' => '_c', '_color_dark' => '_d'] as $from => $to) {
                if (!array_key_exists($k . $from, $a)) continue;
                $v = strtolower(trim((string) $a[$k . $from]));
                if ($v === 'auto') $v = '';
                if ($v !== '' && ($to === '_d' ? Colors::hex($v) : Colors::cleanBase($v)) === '') throw new ApiError(422, "Unbekannte Farbe „{$v}“ für $k$from (auto, " . implode(', ', array_keys(Colors::BASE)) . ' oder #RRGGBB; im Dunkeln nur auto oder #RRGGBB).');
                $in[$part . $to] = $v;
                // neue Farbe ohne Dunkel-Angabe: Dunkel-Wert wieder automatisch
                if ($to === '_c' && !array_key_exists($k . '_color_dark', $a)) $in[$part . '_d'] = '';
            }
        }
        if (!$in) throw new ApiError(422, 'Keine Angabe zum Aussehen (fit, rest, names, edge_px, inner_lines, inner_px, rest_color, edge_color, inner_color, hover, shadow, list, label_size, label_style, label_caps).');
        Repo::saveLook($m['id'], $in);
        return ['ok' => true, 'look' => self::lookOf((array) Repo::map($m['id']))];
    }

    private static function setColors(int $id, array $regionsIn, array $unitsIn, ?string $palette): array
    {
        $m = self::map($id);
        $s = self::state($m);
        $byId = [];
        foreach ($s['regions'] as $r) $byId[$r['id']] = $r;
        $t = $m['source'] === 'table' ? Bound::table($m) : null;
        $paint = $m['paint'];
        $errors = [];
        foreach ($regionsIn as $i => $v) {
            $rid = (int) ($v['region'] ?? 0);
            $reg = $byId[$rid] ?? null;
            if (!$reg && $t && $rid > 0 && Entries::find($t, $rid)) $reg = ['id' => $rid, 'key' => 'e' . $rid];
            if (!$reg) throw new ApiError(404, 'Farbe ' . ($i + 1) . ': Gebiet ' . $rid . ' gehört nicht zu dieser Karte.');
            $raw = strtolower(trim((string) ($v['color'] ?? 'auto')));
            $c = $raw === 'auto' || $raw === '' ? '' : Colors::clean($raw);
            if ($raw !== 'auto' && $raw !== '' && $c === '') throw new ApiError(422, 'Farbe „' . $raw . '“ unbekannt: auto, accent, accent-soft, accent-deep, surface, muted, p1–p12 oder #RRGGBB.');
            $d = str_starts_with($c, '#') ? Colors::hex((string) ($v['dark'] ?? '')) : '';
            if (!$t) {
                app()->db->update(Repo::REGIONS, ['color' => $c, 'color_dark' => $d, 'updated_at' => now()], 'id = ? AND map_id = ?', [$rid, $m['id']]);
                continue;
            }
            if ($c !== '' && !str_starts_with($c, '#')) throw new ApiError(422, 'Bei Karten aus einer Datentabelle: color auto oder #RRGGBB.');
            $b = $m['binding'];
            if ($b['color'] !== '') {
                $e = Entries::find($t, $rid);
                if (!$e) continue;
                if (($why = EntryAssign::reason($t, $e)) !== null) { $errors[] = Entries::title($t, $e) . ': ' . $why; continue; }
                $in = [$b['color'] => $c, 'status' => $e['status']];
                if (($b['color_dark'] ?? '') !== '') $in[$b['color_dark']] = $d;
                [, $errs] = Entries::save($t, $rid, $in, __('Gebietskarte „{title}“: Farbe', ['title' => $m['title']]));
                if ($errs) $errors[] = Entries::title($t, $e) . ': ' . implode(' ', array_map('strval', $errs));
            } elseif ($c !== '') {
                $paint['r']['e' . $rid] = ['c' => $c, 'd' => $d];
            } else {
                unset($paint['r']['e' . $rid]);
            }
        }
        foreach ($unitsIn as $i => $v) {
            $res = self::resolve([(string) ($v['unit'] ?? '')], $m, $s);
            self::failOn($res);
            if (!$res['ids']) throw new ApiError(422, 'Fläche ' . ($i + 1) . ': unit fehlt.');
            $u = $res['ids'][0];
            $c = isset($v['color']) && $v['color'] !== null ? Colors::hex((string) $v['color']) : '';
            if (isset($v['color']) && $v['color'] !== null && $c === '') throw new ApiError(422, 'Fläche „' . ($v['unit'] ?? '') . '“: color als #RRGGBB oder null.');
            if ($c === '') unset($paint['u'][$u]);
            else $paint['u'][$u] = ['c' => $c, 'd' => Colors::hex((string) ($v['dark'] ?? ''))];
        }
        Repo::savePaint($m['id'], $paint);
        if ($palette !== null) {
            if (!in_array($palette, Repo::ENUMS['palette'], true)) throw new ApiError(422, 'palette: default oder accent.');
            Repo::saveLook($m['id'], ['palette' => $palette]);
        }
        if ($errors) throw new ApiError(422, 'Teilweise gespeichert, nicht gespeichert: ' . implode(' · ', $errors));
        $after = self::getMap($m['id'], false);
        return ['ok' => true, 'regions' => array_map(fn($r) => ['id' => $r['id'], 'name' => $r['name'], 'color' => $r['color']], $after['regions']), 'unit_colors' => $after['unit_colors'], 'palette' => $after['look']['palette']];
    }

    private static function deleteRegion(int $mapId, int $rid): array
    {
        $m = self::map($mapId);
        if ($m['source'] === 'table') throw new ApiError(422, 'Gebiete dieser Karte sind Einträge – Eintrag löschen oder Flächen mit assign_area_units (mode set, leere Liste) entfernen.');
        $r = Repo::region($rid);
        if (!$r || $r['map_id'] !== $m['id']) throw new ApiError(404, 'Gebiet ' . $rid . ' gehört nicht zu dieser Karte.');
        Repo::deleteRegion($m['id'], $rid);
        return ['ok' => true, 'deleted' => ['id' => $rid, 'name' => $r['name']]];
    }
}
