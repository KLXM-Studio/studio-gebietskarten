<?php
// SPDX-License-Identifier: MIT
// KLXM Studio – Gebietskarten. Copyright (C) 2026 KLXM and contributors (see LICENSE)
declare(strict_types=1);

namespace Klxm\Gebietskarten;

use Core\Http\HttpException;
use Core\Http\Request;
use Core\Http\Response;

/**
 * Verwaltung → Gebietskarten (Recht gebietskarten.edit; Anmeldung, Recht und CSRF prüft der Router):
 * Karten anlegen, Ebene und Ausschnitt wählen, Gebiete bilden (Klick auf die Karte oder Liste), Angaben je Gebiet,
 * Vorschau hell/dunkel, Kartendaten nachladen, Export als SVG in die Mediathek bzw. den Grafik-Editor.
 */
final class AdminController extends \Core\Http\Controllers\Admin\AdminController
{
    private function guard(): void
    {
        if (!Gebietskarten::on()) throw new HttpException(404);
    }

    private function mapOr404(string $id): array
    {
        $this->guard();
        $m = Repo::map((int) $id);
        if (!$m) throw new HttpException(404);
        return $m;
    }

    private function to(string $path, string $type, string $msg): Response
    {
        app()->session->flash($type, $msg);
        return Response::redirect(url($path), 303);
    }

    public function index(Request $r): Response
    {
        $this->guard();
        $maps = [];
        foreach (Repo::maps() as $m) $maps[] = $m + ['count' => count(Bound::regionsOf($m))];
        return Gebietskarten::page('index', ['maps' => $maps, 'packs' => DataPacks::installed()]);
    }

    public function create(Request $r): Response
    {
        $this->guard();
        $in = (array) ($r->post['m'] ?? []);
        $id = Repo::saveMap(null, $in + ['options' => Repo::OPTIONS]);
        // Eigene Karte: gleich ein erstes Gebiet, damit Klicks auf die Karte sofort etwas zuordnen
        if (($in['source'] ?? 'own') !== 'table') Repo::saveRegion($id, null, ['name' => __('Gebiet 1')]);
        return $this->to(Gebietskarten::ADMIN . '/' . $id, 'success', __('Karte angelegt. Wählen Sie ein Gebiet und klicken Sie auf die Flächen.'));
    }

    public function edit(Request $r, string $id): Response
    {
        $m = $this->mapOr404($id);
        // Editor: bei Datentabellen auch Entwürfe (neue Gebiete vor dem Veröffentlichen zuordnen); Vorschau wie auf der Website
        $regions = Bound::regionsOf($m, true);
        $geo = Render::geometry($m, $regions, true);
        $table = $m['source'] === 'table' ? Bound::table($m) : null;
        $edit = (int) $r->str('gebiet');
        // Datentabelle: Zuordnung per Klick nur mit Recht auf die Tabelle und schreibbarem Feld; je Eintrag die Regeln des Cores
        $assignReason = $m['source'] === 'table' ? EntryAssign::mapReason($table, $m) : null;
        $locked = [];
        if ($table && $assignReason === null) {
            foreach ($regions as $reg) {
                $e = \Core\Data\Entries::find($table, (int) $reg['id']);
                $why = $e ? EntryAssign::reason($table, $e) : __('Eintrag nicht gefunden.');
                if ($why !== null) $locked[(int) $reg['id']] = $why;
            }
        }
        // Beschriftungen: Editor-Karte (verschiebbar) und je Gebiet, ob der Text hier änderbar ist (Datentabelle mit Feld „label“)
        $layout = [];
        $published = array_values(array_filter($regions, fn($x) => empty($x['draft'])));
        $labelBox = Render::html($m, ['labelEdit' => true, 'assets' => false, 'regions' => $published], $layout);
        $textLock = [];
        if ($table && Labels::field($table, $m)) {
            foreach ($regions as $reg) if (($why = Labels::textReason($table, $m, $reg)) !== null) $textLock[$reg['key']] = $why;
        }
        return Gebietskarten::page('edit', ['map' => $m, 'regions' => $regions, 'geo' => $geo, 'table' => $table, 'editRegion' => $edit,
            'tables' => self::tableOptions(), 'preview' => Render::html($m, ['preview' => true, 'assets' => false]),
            'kitLight' => Preview::kit(false), 'kitDark' => Preview::kit(true), 'darkOn' => Preview::darkOn(),
            'assignReason' => $assignReason, 'locked' => $locked, 'labelBox' => $labelBox, 'labelInfo' => self::labelInfo($layout),
            'labelBound' => $table && Labels::field($table, $m), 'textLock' => $textLock, 'labelRegions' => $published,
            'canCreate' => $table && \Core\Data\EntryEdit::canTable($table) && $assignReason === null,
            'canPublish' => $table && can('data.publish', $table['handle'])]);
    }

    /** Angaben je Beschriftung für das Formular des Editors (Lage, Größe, Ton, Kontrast, Platz) */
    private static function labelInfo(array $layout): array
    {
        $out = [];
        foreach ($layout as $k => $l) {
            $out[$k] = array_intersect_key($l, array_flip(['visible', 'manual', 'leader', 'anchorManual', 'size', 'fits', 'fitsPhone', 'style', 'toneL', 'toneD', 'cL', 'cD']));
        }
        return $out;
    }

    /**
     * Beschriftungen: JSON {"labels": {"r12": {show, text, pos, anchor, leader, size, style, caps}}, "texts": {"e3": "…"}, "draft": bool}.
     * draft = nur neu zeichnen (Vorschau beim Ziehen und Ändern), sonst speichern. Datentabelle mit Feld „label“: Texte gehen in die
     * Einträge (Regeln des Cores wie bei der Zuordnung), Lage und Gestaltung in die Karte (Kartenmetadaten).
     */
    public function labels(Request $r, string $id): Response
    {
        $m = $this->mapOr404($id);
        $regions = Bound::regionsOf($m);
        $clean = Labels::cleanAll($r->post['labels'] ?? [], array_column($regions, 'key'));
        $draft = filter_var($r->post['draft'] ?? false, FILTER_VALIDATE_BOOL);
        // Schalter „Namen in der Karte zeigen“ (seit 0.10.0 im Reiter Beschriftungen, Option labels)
        $show = array_key_exists('show', (array) $r->post) ? filter_var($r->post['show'], FILTER_VALIDATE_BOOL) : null;
        if ($show !== null) $m['options']['labels'] = $show;
        // Reiter „Aussehen“ (seit 0.10.0): Ausschnitt, Flächen ohne Gebiet, Stil, Hover … im selben Entwurf bzw. Speichern
        $look = is_array($r->post['options'] ?? null) ? $r->post['options'] : [];
        if ($look) $m['options'] = Repo::look($m['options'], $look);
        // noch nicht gespeicherte Farben aus dem Reiter „Farben“ (nur Vorschau): Gebiete und einzelne Flächen
        $pd = is_array($r->post['paint'] ?? null) ? $r->post['paint'] : [];
        if (isset($pd['palette']) && in_array($pd['palette'], Repo::ENUMS['palette'], true)) $m['options']['palette'] = (string) $pd['palette'];
        foreach ((array) ($pd['units'] ?? []) as $u => $v) {
            if (!preg_match('~^\d{2,12}$~', (string) $u)) continue;
            if (is_array($v) && Colors::hex((string) ($v['c'] ?? '')) !== '') $m['paint']['u'][(string) $u] = ['c' => Colors::hex((string) $v['c']), 'd' => Colors::hex((string) ($v['d'] ?? ''))];
            else unset($m['paint']['u'][(string) $u]);
        }
        $regionPaint = (array) ($pd['regions'] ?? []);
        $table = $m['source'] === 'table' ? Bound::table($m) : null;
        $bound = $table && Labels::field($table, $m);
        $texts = $bound && is_array($r->post['texts'] ?? null) ? array_map(fn($t) => is_scalar($t) ? (string) $t : '', $r->post['texts']) : [];
        if ($bound) foreach ($clean as $k => $sx) { unset($sx['text']); if ($sx) $clean[$k] = $sx; else unset($clean[$k]); }
        $errors = [];
        $saved = 0;
        if (!$draft) {
            if ($texts) {
                $res = Labels::saveEntryTexts($m, $regions, $texts);
                $errors = $res['errors'];
                $saved = $res['saved'];
            }
            Repo::saveLabels($m['id'], $clean);
            if ($show !== null || $look) Repo::saveLook($m['id'], $look + ($show !== null ? ['labels' => $show] : []));
            $m = (array) Repo::map($m['id']);
            $regions = Bound::regionsOf($m);
        } else {
            $m['labels'] = $clean;
            foreach ($regions as $i => $reg) {
                if (array_key_exists($reg['key'], $texts) && Labels::textReason($table, $m, $reg) === null) $regions[$i]['label_field'] = Labels::cleanText($texts[$reg['key']]);
            }
        }
        // noch nicht gespeicherte Zuordnung aus dem Reiter „Gebiete“ (nur Vorschau): je Gebiet die vollständige Liste der Flächen
        foreach ((array) ($pd['assign'] ?? []) as $key => $list) {
            foreach ($regions as $i => $reg) if ($reg['key'] === (string) $key) { $regions[$i]['units'] = Repo::unitList((array) $list); $regions[$i]['raw'] = []; }
        }
        if ($regionPaint) {
            foreach ($regions as $i => $reg) {
                $v = $regionPaint[$reg['key']] ?? null;
                if (!is_array($v) || !array_key_exists('c', $v)) continue;
                $c = Colors::clean((string) $v['c']);
                $regions[$i]['color'] = $c;
                $regions[$i]['color_dark'] = str_starts_with($c, '#') ? Colors::hex((string) ($v['d'] ?? '')) : '';
            }
        }
        $layout = [];
        $box = Render::html($m, ['labelEdit' => true, 'assets' => false, 'regions' => $regions], $layout);
        $msg = $draft ? '' : ($errors ? __('Beschriftungen gespeichert, nicht gespeichert: {list}', ['list' => implode(' · ', $errors)])
            : ($saved === 1 ? __('Beschriftungen gespeichert (1 Eintrag geändert).') : ($saved ? __('Beschriftungen gespeichert ({n} Einträge geändert).', ['n' => $saved]) : __('Beschriftungen gespeichert.'))));
        $live = in_array($r->post['live'] ?? '', ['link', 'info'], true)
            ? Render::html($m, ['preview' => true, 'live' => true, 'action' => (string) $r->post['live'], 'assets' => false, 'regions' => $regions]) : null;
        return Response::json(['ok' => !$errors, 'message' => $msg, 'box' => $box, 'live' => $live, 'info' => (object) self::labelInfo($layout),
            'texts' => (object) array_column(array_map(fn($x) => ['k' => $x['key'], 't' => Labels::text($x, (array) ($m['labels'][$x['key']] ?? []))], $regions), 't', 'k'),
            'preview' => Render::html($m, ['preview' => true, 'assets' => false, 'regions' => $regions])]);
    }

    /**
     * Abschnitt „Darstellung“: JSON {"options": {hover, shadow, pill_shadow, palette, label_size, label_style, label_caps}, "draft": bool}.
     * draft = nur Vorschau neu zeichnen (sofort beim Ändern), sonst speichern; Antwort mit Vorschau (die Karte der Beschriftungen
     * zeichnet ihr Editor danach selbst neu – mit seinem eigenen Entwurf).
     */
    public function look(Request $r, string $id): Response
    {
        $m = $this->mapOr404($id);
        $in = is_array($r->post['options'] ?? null) ? $r->post['options'] : [];
        $draft = filter_var($r->post['draft'] ?? false, FILTER_VALIDATE_BOOL);
        if ($draft) {
            $m['options'] = Repo::look($m['options'], $in);
        } else {
            Repo::saveLook($m['id'], $in);
            $m = (array) Repo::map($m['id']);
        }
        return Response::json(['ok' => true, 'message' => $draft ? '' : __('Darstellung gespeichert.'),
            'preview' => Render::html($m, ['preview' => true, 'assets' => false]), 'options' => array_intersect_key($m['options'], array_flip(Repo::LOOK))]);
    }

    /** „Automatisch neu setzen“: alle Beschriftungen an den Pol der Unzugänglichkeit (auch Bestandskarten), eigene Texte und Stile bleiben */
    public function labelsAuto(Request $r, string $id): Response
    {
        $m = $this->mapOr404($id);
        Repo::saveLabels($m['id'], Labels::resetPositions($m['labels']), 'pole');
        return $this->to(Gebietskarten::ADMIN . '/' . $m['id'] . '#gk-beschriftung', 'success', __('Beschriftungen automatisch neu gesetzt.'));
    }

    /** Datentabellen für die Bindung (ohne Eingangs-Tabellen) */
    private static function tableOptions(): array
    {
        $o = ['' => '–'];
        foreach (\Core\Data\Tables::content() as $t) $o[$t['handle']] = $t['name'] . (\Core\Data\Tables::isShared($t) ? ' · ' . __('geteilt') : '');
        return $o;
    }

    public function save(Request $r, string $id): Response
    {
        $m = $this->mapOr404($id);
        $in = (array) ($r->post['m'] ?? []);
        foreach (array_keys(Repo::OPTIONS) as $k) {
            if (is_bool(Repo::OPTIONS[$k])) $in['options'][$k] = !empty($in['options'][$k]);
        }
        // Lage der Beschriftung (bisherige oder neue) ändert nur „Automatisch neu setzen“, die Darstellung nur ihr Abschnitt
        $in['options']['label_mode'] = $m['options']['label_mode'];
        foreach (Repo::LOOK as $k) $in['options'][$k] = $m['options'][$k];
        $in['scope'] = (array) ($in['scope'] ?? []);
        $in['binding'] = (array) ($in['binding'] ?? []) + $m['binding'];
        Repo::saveMap($m['id'], $in);
        return $this->to(Gebietskarten::ADMIN . '/' . $m['id'] . '#einstellungen', 'success', __('Karte gespeichert.'));
    }

    /**
     * Zuordnung speichern: JSON {"regions": {"12": ["05170", …]}} (Editor) bzw. Formular units[12] = "05170, 05154".
     * Eigene Karte: Gebiete dieser Erweiterung. Datentabelle: das Feld mit den Flächen in den Einträgen (EntryAssign – Rechte,
     * Versionen und Protokoll des Cores); nicht änderbare Einträge melden einen Grund.
     */
    public function assign(Request $r, string $id): Response
    {
        $m = $this->mapOr404($id);
        $by = [];
        foreach ((array) ($r->post['regions'] ?? $r->post['units'] ?? []) as $rid => $list) $by[(int) $rid] = Repo::unitList(is_array($list) ? $list : (string) $list);
        $json = $r->wantsJson() || str_contains((string) ($r->server['CONTENT_TYPE'] ?? ''), 'json');
        if ($m['source'] === 'table') {
            $published = array_column(Bound::regionsOf($m), 'id');
            $res = EntryAssign::save($m, $by, array_values(array_diff(array_keys($by), $published)));
            $m = (array) Repo::map($m['id']);
            $geo = Render::geometry($m, Bound::regionsOf($m, true), true);
            $msg = $res['errors'] ? __('{n} Einträge gespeichert, nicht gespeichert: {list}', ['n' => $res['saved'], 'list' => implode(' · ', $res['errors'])])
                : ($res['saved'] === 1 ? __('1 Eintrag gespeichert.') : __('{n} Einträge gespeichert.', ['n' => $res['saved']]));
            if ($json) return Response::json(['ok' => !$res['errors'], 'saved' => $res['saved'], 'errors' => array_values($res['errors']), 'message' => $msg,
                'owner' => (object) $geo['owner'], 'preview' => Render::html($m, ['preview' => true, 'assets' => false])]);
            return $this->to(Gebietskarten::ADMIN . '/' . $m['id'], $res['errors'] ? 'error' : 'success', $msg);
        }
        Repo::saveAssignment($m['id'], $by);
        if ($json) {
            $m = (array) Repo::map($m['id']);
            return Response::json(['ok' => true, 'message' => __('Zuordnung gespeichert.'), 'preview' => Render::html($m, ['preview' => true, 'assets' => false])]);
        }
        return $this->to(Gebietskarten::ADMIN . '/' . $m['id'], 'success', __('Zuordnung gespeichert.'));
    }

    /** Neues Gebiet einer eigenen Karte (bestehende Gebiete: Name und Farbe paint(), Flächen assign(), übrige Angaben saveDetails()) */
    public function saveRegion(Request $r, string $id): Response
    {
        $m = $this->mapOr404($id);
        if ($m['source'] === 'table') throw new HttpException(422);
        $new = Repo::saveRegion($m['id'], null, ['name' => (string) (((array) ($r->post['g'] ?? []))['name'] ?? '')]);
        return $this->to(Gebietskarten::ADMIN . '/' . $m['id'] . '?gebiet=' . $new . '#gebiete', 'success', __('Gebiet angelegt.'));
    }

    /** @return list<array<string, mixed>> Felder „Weitere Angaben“ eines eigenen Gebiets */
    public static function detailFields(): array
    {
        return [
            ['name' => 'link', 'label' => __('Link (z. B. Seite des Gebiets)'), 'type' => 'link', 'width' => 'half'],
            ['name' => 'media_id', 'label' => __('Bild'), 'type' => 'media', 'width' => 'half'],
            ['name' => 'text', 'label' => __('Infotext'), 'type' => 'richtext'],
            ['name' => 'contact', 'label' => __('Kontakt'), 'type' => 'textarea', 'max' => 2000, 'width' => 'half', 'help' => __('Mehrzeilig, z. B. Ansprechperson, E-Mail, Telefon.')],
        ];
    }

    private function ownRegion(array $m, string $rid): array
    {
        $reg = $m['source'] === 'table' ? null : Repo::region((int) $rid);
        if (!$reg || $reg['map_id'] !== $m['id']) throw new HttpException(404);
        return $reg;
    }

    /** Formular „Weitere Angaben“ (Teil der Seite, der Editor lädt es je Gebiet) */
    public function details(Request $r, string $id, string $rid): Response
    {
        $m = $this->mapOr404($id);
        $reg = $this->ownRegion($m, $rid);
        return self::secure(new Response(\Core\Theme::capture(Gebietskarten::dir() . '/views/admin/_gebiet.php', ['adm' => Gebietskarten::ADMIN . '/' . $m['id'], 'reg' => $reg]), 200));
    }

    /** Weitere Angaben speichern – nur Link, Infotext, Bild, Kontakt; Name, Farbe und Flächen bleiben unberührt */
    public function saveDetails(Request $r, string $id, string $rid): Response
    {
        $m = $this->mapOr404($id);
        $reg = $this->ownRegion($m, $rid);
        [$vals, $errs] = \Core\Fields::sanitize(self::detailFields(), (array) ($r->post['d' . $reg['id']] ?? []));
        $json = $r->wantsJson();
        if ($errs) {
            $msg = implode(' ', array_map('strval', $errs));
            return $json ? Response::json(['ok' => false, 'message' => $msg]) : $this->to(Gebietskarten::ADMIN . '/' . $m['id'] . '?gebiet=' . $reg['id'] . '#gk-gebiet', 'error', $msg);
        }
        Repo::saveDetails($reg, $vals);
        if ($json) return Response::json(['ok' => true, 'preview' => Render::html((array) Repo::map($m['id']), ['preview' => true, 'assets' => false])]);
        return $this->to(Gebietskarten::ADMIN . '/' . $m['id'] . '?gebiet=' . $reg['id'] . '#gk-gebiet', 'success', __('Gebiet gespeichert.'));
    }

    /**
     * Neues Gebiet einer Karte aus einer Datentabelle: Eintrag als Entwurf anlegen (Titel, auf Wunsch Farbe) – über die Mittel des
     * Cores (Entries::save: Prüfung, Version, Ereignis). Hat die Tabelle weitere Pflichtfelder, führt der Hinweis zum Formular.
     */
    public function createEntry(Request $r, string $id): Response
    {
        $m = $this->mapOr404($id);
        $t = $m['source'] === 'table' ? Bound::table($m) : null;
        if (!$t || !\Core\Data\EntryEdit::canTable($t)) throw new HttpException(403);
        $name = trim(strip_tags((string) ($r->post['name'] ?? '')));
        $back = Gebietskarten::ADMIN . '/' . $m['id'];
        if ($name === '') return $this->to($back . '#gebiete', 'error', __('Bitte einen Namen angeben.'));
        $b = $m['binding'];
        $tf = (string) ($t['settings']['title_field'] ?? '');
        $field = $b['name'] !== '' ? $b['name'] : $tf;
        if ($field === '') return $this->to($back . '#gebiete', 'error', __('Die Tabelle hat kein Titelfeld – bitte den Eintrag in der Datentabelle anlegen.'));
        $in = [$field => $name, 'status' => 'draft'];
        if ($tf !== '' && $tf !== $field) $in[$tf] = $name;
        $color = Colors::hex((string) ($r->post['color'] ?? ''));
        if ($color !== '' && $b['color'] !== '') $in[$b['color']] = $color;
        [$eid, $errors] = \Core\Data\Entries::save($t, null, $in, __('Gebietskarte „{title}“: neues Gebiet', ['title' => $m['title']]));
        if (!$eid || $errors) {
            return $this->to($back . '#gebiete', 'error', __('Gebiet nicht angelegt: {list} Bitte den Eintrag in der Datentabelle anlegen.', ['list' => implode(' ', array_map('strval', (array) $errors))]));
        }
        return $this->to($back . '?gebiet=' . (int) $eid . '#gebiete', 'success', __('„{name}“ als Entwurf angelegt. Klicken Sie jetzt auf die Flächen und speichern Sie; veröffentlichen, sobald es fertig ist.', ['name' => $name]));
    }

    /** Entwurf eines Gebiets (Eintrag) veröffentlichen – Recht „Veröffentlichen“ der Tabelle, Core Entries::setStatus */
    public function publishEntry(Request $r, string $id, string $eid): Response
    {
        $m = $this->mapOr404($id);
        $t = $m['source'] === 'table' ? Bound::table($m) : null;
        $e = $t ? \Core\Data\Entries::find($t, (int) $eid) : null;
        if (!$t || !$e) throw new HttpException(404);
        if (!can('data.publish', $t['handle']) || \Core\Data\EntryEdit::reason($t, $e) !== null) throw new HttpException(403);
        \Core\Data\Entries::setStatus($t, [(int) $e['id']], 'published');
        Render::flushCache();
        \Core\PageCache::clear();
        return $this->to(Gebietskarten::ADMIN . '/' . $m['id'] . '?gebiet=' . (int) $e['id'] . '#gebiete', 'success', __('„{name}“ ist veröffentlicht und erscheint auf der Karte.', ['name' => \Core\Data\Entries::title($t, $e)]));
    }

    /**
     * Farben und Namen aus dem Editor (seit 0.10.0), JSON:
     *   regions: {"r12"|"e5": {"c": "#rrggbb"|"", "d": "#rrggbb"|"", "name": "…"}} – Farbe leer = automatisch
     *   units:   {"05170": {"c": "#rrggbb", "d": ""} | null} – einzelne Flächen, null = Farbe entfernen
     * Eigene Karte: im Gebiet. Datentabelle mit Farbfeld: im Eintrag (Regeln des Cores); ohne Farbfeld: in der Karte (paint.r).
     */
    public function paint(Request $r, string $id): Response
    {
        $m = $this->mapOr404($id);
        $palette = in_array($r->post['palette'] ?? '', Repo::ENUMS['palette'], true) ? (string) $r->post['palette'] : null;
        // Vorschau (draft): wirksame Farben aller Gebiete und Flächen wie auf der Website – nichts wird gespeichert
        if (filter_var($r->post['draft'] ?? false, FILTER_VALIDATE_BOOL)) {
            return Response::json(['ok' => true] + self::effectiveColors($m, (array) ($r->post['regions'] ?? []), (array) ($r->post['units'] ?? []), $palette));
        }
        if ($palette !== null) Repo::saveLook($m['id'], ['palette' => $palette]);
        $paint = $m['paint'];
        $errors = [];
        $t = $m['source'] === 'table' ? Bound::table($m) : null;
        foreach ((array) ($r->post['regions'] ?? []) as $key => $v) {
            if (!is_array($v) || !preg_match('~^([re])(\d+)$~', (string) $key, $k)) continue;
            $c = Colors::hex((string) ($v['c'] ?? ''));
            $tok = $c === '' ? Colors::clean((string) ($v['c'] ?? '')) : $c;   // Kit-Farbe (Token) oder Palette bleiben möglich
            $d = $c !== '' ? Colors::hex((string) ($v['d'] ?? '')) : '';
            if ($k[1] === 'r' && $m['source'] !== 'table') {
                $reg = Repo::region((int) $k[2]);
                if (!$reg || $reg['map_id'] !== $m['id']) continue;
                $row = ['color' => $tok, 'color_dark' => $d, 'updated_at' => now()];
                if (isset($v['name']) && trim((string) $v['name']) !== '') $row['name'] = mb_substr(trim((string) $v['name']), 0, 160);
                app()->db->update(Repo::REGIONS, $row, 'id = ?', [$reg['id']]);
            } elseif ($k[1] === 'e' && $t) {
                $b = $m['binding'];
                if ($b['color'] !== '') {
                    $e = \Core\Data\Entries::find($t, (int) $k[2]);
                    if (!$e) continue;
                    if (($why = EntryAssign::reason($t, $e)) !== null) { $errors[] = \Core\Data\Entries::title($t, $e) . ': ' . $why; continue; }
                    $in = [$b['color'] => $c, 'status' => $e['status']];
                    if (($b['color_dark'] ?? '') !== '') $in[$b['color_dark']] = $d;
                    [, $errs] = \Core\Data\Entries::save($t, (int) $e['id'], $in, __('Gebietskarte „{title}“: Farbe', ['title' => $m['title']]));
                    if ($errs) $errors[] = \Core\Data\Entries::title($t, $e) . ': ' . implode(' ', array_map('strval', $errs));
                } elseif ($c !== '') {
                    $paint['r']['e' . (int) $k[2]] = ['c' => $c, 'd' => $d];
                } else {
                    unset($paint['r']['e' . (int) $k[2]]);
                }
            }
        }
        foreach ((array) ($r->post['units'] ?? []) as $u => $v) {
            $u = (string) $u;
            if (!preg_match('~^\d{2,12}$~', $u)) continue;
            $c = is_array($v) ? Colors::hex((string) ($v['c'] ?? '')) : '';
            if ($c === '') unset($paint['u'][$u]);
            else $paint['u'][$u] = ['c' => $c, 'd' => Colors::hex((string) ($v['d'] ?? ''))];
        }
        Repo::savePaint($m['id'], $paint);
        $m = (array) Repo::map($m['id']);
        return Response::json(self::effectiveColors($m, [], [], null) + ['ok' => !$errors, 'message' => $errors ? __('Nicht gespeichert: {list}', ['list' => implode(' · ', $errors)]) : __('Farben gespeichert.'),
            'paint' => $m['paint'], 'preview' => Render::html($m, ['preview' => true, 'assets' => false])]);
    }

    /**
     * Wirksame Farben (Näherung wie Vorschau und Website): je Gebiet hell/dunkel nach Farbe des Gebiets, Palette und Nachbarn, je
     * eingefärbter Fläche hell/dunkel. $over: geänderte Gebiete {key: {c, d}}, $units: geänderte Flächen {ags: {c, d}|null}.
     * @return array{colors: array<string, array{l: string, d: string, auto: bool}>, units: array<string, array{l: string, d: string}>}
     */
    private static function effectiveColors(array $m, array $over, array $units, ?string $palette): array
    {
        $regions = Bound::regionsOf($m, true);
        foreach ($regions as $i => $reg) {
            if (!isset($over[$reg['key']]) || !is_array($over[$reg['key']])) continue;
            $v = $over[$reg['key']];
            if (array_key_exists('c', $v)) {
                $c = Colors::clean((string) $v['c']);
                $regions[$i]['color'] = $c;
                $regions[$i]['color_dark'] = str_starts_with($c, '#') ? Colors::hex((string) ($v['d'] ?? '')) : '';
            }
        }
        $kitL = Preview::kit(false);
        $kitD = Preview::kit(true);
        $effs = Colors::assign($regions, (array) (Render::geometry($m, $regions, true)['neighbors'] ?? []), $palette ?? (string) $m['options']['palette']);
        $out = ['colors' => [], 'units' => []];
        foreach ($regions as $reg) {
            $eff = $effs[$reg['key']];
            $out['colors'][$reg['key']] = ['l' => Colors::approx($eff, $kitL), 'd' => Colors::approxDark($eff, (string) $reg['color_dark'], $kitD), 'auto' => $reg['color'] === ''];
        }
        $paint = (array) ($m['paint']['u'] ?? []);
        foreach ($units as $u => $v) {
            if (!preg_match('~^\d{2,12}$~', (string) $u)) continue;
            if (is_array($v) && Colors::hex((string) ($v['c'] ?? '')) !== '') $paint[(string) $u] = ['c' => Colors::hex((string) $v['c']), 'd' => Colors::hex((string) ($v['d'] ?? ''))];
            else unset($paint[(string) $u]);
        }
        foreach ($paint as $u => $v) $out['units'][(string) $u] = ['l' => $v['c'], 'd' => $v['d'] !== '' ? $v['d'] : Colors::dark($v['c'], $kitD)];
        $out['colors'] = (object) $out['colors'];
        $out['units'] = (object) $out['units'];
        return $out;
    }

    public function deleteRegion(Request $r, string $id, string $rid): Response
    {
        $m = $this->mapOr404($id);
        Repo::deleteRegion($m['id'], (int) $rid);
        return $this->to(Gebietskarten::ADMIN . '/' . $m['id'] . '#gk-gebiete', 'success', __('Gebiet gelöscht.'));
    }

    /** Reihenfolge der Gebiete (Ziehen, Auf/Ab-Knöpfe, Alt+Pfeil): ids[] in neuer Folge. JSON: neue Farben (Palette folgt der Position) und Vorschau */
    public function reorder(Request $r, string $id): Response
    {
        $m = $this->mapOr404($id);
        if ($m['source'] === 'table') return Response::fail(__('Die Reihenfolge der Gebiete aus einer Datentabelle folgt der Tabelle.'), 422);
        Repo::reorder($m['id'], array_map('intval', (array) ($r->post['ids'] ?? [])));
        if (!$r->wantsJson() && !str_contains((string) ($r->server['CONTENT_TYPE'] ?? ''), 'json')) {
            return $this->to(Gebietskarten::ADMIN . '/' . $m['id'] . '#gk-gebiete', 'success', __('Reihenfolge gespeichert.'));
        }
        $regions = Repo::regions($m['id']);
        $kit = Preview::kit(false);
        $colors = [];
        $effs = Colors::assign($regions, (array) (Render::geometry($m, $regions)['neighbors'] ?? []), (string) $m['options']['palette']);
        foreach ($regions as $reg) $colors[(string) $reg['id']] = Colors::approx($effs[$reg['key']], $kit);
        return Response::json(['ok' => true, 'order' => array_map(fn($x) => $x['id'], $regions), 'colors' => (object) $colors,
            'preview' => Render::html($m, ['preview' => true, 'assets' => false])]);
    }

    public function delete(Request $r, string $id): Response
    {
        $m = $this->mapOr404($id);
        Repo::deleteMap($m['id']);
        return $this->to(Gebietskarten::ADMIN, 'success', __('Karte „{title}“ gelöscht.', ['title' => $m['title']]));
    }

    /** Vorschau wie auf der Website (Fragment), z. B. nach Änderungen im Editor */
    public function preview(Request $r, string $id): Response
    {
        $m = $this->mapOr404($id);
        return Response::json(['ok' => true, 'html' => Render::html($m, ['preview' => true, 'assets' => false])]);
    }

    /** Karte als bereinigtes SVG in die Mediathek – mit Grafik-Editor gleich dort weiterbearbeiten */
    public function toGraphic(Request $r, string $id): Response
    {
        $m = $this->mapOr404($id);
        if (!can('media.upload')) throw new HttpException(403);
        $svg = Render::svg($m, Preview::kit(false));
        $tmp = tempnam(sys_get_temp_dir(), 'gk');
        if ($tmp === false || file_put_contents($tmp, $svg) === false) return $this->to(Gebietskarten::ADMIN . '/' . $m['id'], 'error', __('Datei nicht speicherbar.'));
        [$media, $err] = \Core\Media::import($tmp, \Core\Media::fileSlug($m['title']) . '.svg', __('Karte: {title}', ['title' => $m['title']]),
            ['title' => $m['title'], 'credit' => Render::sourceText($m), 'tags' => 'gebietskarte']);
        @unlink($tmp);
        if (!$media) return $this->to(Gebietskarten::ADMIN . '/' . $m['id'], 'error', (string) $err);
        if (Gebietskarten::grafikActive()) return Response::redirect(url('/admin/grafik/editor?media=' . (int) $media['id']), 303);
        return $this->to('/admin/media?id=' . (int) $media['id'], 'success', __('Karte als SVG in der Mediathek abgelegt.'));
    }

    public function data(Request $r): Response
    {
        $this->guard();
        return Gebietskarten::page('data', ['packs' => DataPacks::installed(), 'source' => DataPacks::source(),
            'needed' => self::neededParts()]);
    }

    /** Länder, die Karten mit Ebene Gemeinden brauchen (leerer Ausschnitt = alle). @return list<string> */
    private static function neededParts(): array
    {
        $need = [];
        foreach (Repo::maps() as $m) {
            if ($m['level'] !== 'gemeinden') continue;
            foreach ($m['scope'] ?: array_keys(Bases::LAENDER) as $sn) $need[(string) $sn] = true;
        }
        return array_map('strval', array_keys($need));
    }

    public function dataInstall(Request $r): Response
    {
        $this->guard();
        // Kartendaten gelten für die ganze Installation – nur, wer die Funktionen verwalten darf (oder die Konsole)
        if (!can('settings.edit') && !can(Gebietskarten::PERM)) throw new HttpException(403);
        $parts = Bases::cleanScope('de', (array) ($r->post['parts'] ?? []));
        if (($r->post['do'] ?? '') === 'remove') {
            $n = DataPacks::remove($parts);
            return $this->to(Gebietskarten::ADMIN . '/kartendaten', 'success', __('{n} Datei(en) entfernt.', ['n' => $n]));
        }
        if (!$parts) return $this->to(Gebietskarten::ADMIN . '/kartendaten', 'error', __('Bitte mindestens ein Land wählen.'));
        try {
            $res = DataPacks::install($parts);
        } catch (\Throwable $e) {
            return $this->to(Gebietskarten::ADMIN . '/kartendaten', 'error', $e->getMessage());
        }
        if ($res['failed']) {
            $list = [];
            foreach ($res['failed'] as $sn => $msg) $list[] = (Bases::LAENDER[$sn] ?? $sn) . ': ' . $msg;
            return $this->to(Gebietskarten::ADMIN . '/kartendaten', 'error', __('Nicht geladen: {list}', ['list' => implode('; ', $list)]));
        }
        return $this->to(Gebietskarten::ADMIN . '/kartendaten', 'success', __('{n} Land/Länder geladen ({size}).', ['n' => count($res['ok']), 'size' => fmt()->bytes($res['bytes'])]));
    }
}
