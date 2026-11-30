<?php
/**
 * Karte bearbeiten: Gebiete bilden (Klick auf die Karte, Liste mit Suche – eigene Gebiete oder Einträge einer Datentabelle),
 * Reihenfolge (Ziehen, Auf/Ab, Alt+Pfeil), Angaben je Gebiet, Beschriftungen, Darstellung mit Vorschau hell/dunkel (Hover,
 * Schatten, automatische Farben, Stil der Beschriftungen – seit 0.4.0), Einstellungen.
 * @var array $map  @var list<array> $regions  @var array $geo  @var ?array $table  @var int $editRegion  @var array $tables
 * @var string $preview  @var array $kitLight  @var array $kitDark  @var bool $darkOn  @var ?string $assignReason
 * @var array<int, string> $locked  @var array $flash
 * @var string $labelBox  @var array $labelInfo  @var bool $labelBound  @var array<string, string> $textLock
 */
use Core\Fields;
use Klxm\Gebietskarten\Bases;
use Klxm\Gebietskarten\Bound;
use Klxm\Gebietskarten\Colors;
use Klxm\Gebietskarten\Gebietskarten as G;
use Klxm\Gebietskarten\Labels;
use Klxm\Gebietskarten\Preview;

$base = Bases::all()[$map['base']] ?? Bases::all()['de'];
$own = $map['source'] !== 'table';
// per Klick zuordnen: eigene Karte immer, Datentabelle mit Recht auf die Tabelle und schreibbarem Feld
$editable = $own || ($table && $assignReason === null);
$noun = Bases::unitNoun($map['base'], $map['level']);
$nouns = Bases::unitNoun($map['base'], $map['level'], true);
$adm = G::ADMIN . '/' . $map['id'];
$effs = Colors::assign($regions, (array) ($geo['neighbors'] ?? []), (string) $map['options']['palette']);
$color = fn(array $r): string => Colors::approx($effs[(string) $r['key']], $kitLight);
$byKey = array_column($regions, null, 'key');
$free = array_values(array_filter($regions, fn($r) => !isset($locked[(int) $r['id']])));
$pick = $editRegion && isset($byKey[($own ? 'r' : 'e') . $editRegion]) && !isset($locked[$editRegion]) ? $editRegion : 0;

$actions = '<a class="adm-btn adm-btn--ghost" href="' . e(url(G::ADMIN)) . '">' . icon('arrow-left') . ' ' . e(__('Alle Karten')) . '</a>';
if (can('media.upload')) {
    $actions .= '<form method="post" action="' . e(url($adm . '/grafik')) . '">' . csrf_field() . '<button class="adm-btn adm-btn--ghost">' . icon('pen-nib')
        . ' ' . e(G::grafikActive() ? __('Als Grafik weiterbearbeiten') : __('Als SVG in die Mediathek')) . '</button></form>';
}
$scopeText = $map['scope'] ? implode(', ', array_map(fn($s) => $base['parts'][$s] ?? $s, $map['scope'])) : $base['label'];
echo \Core\Theme::capture(__DIR__ . '/_head.php', ['h1' => $map['title'], 'flash' => $flash, 'actions' => $actions,
    'lead' => Bases::levelLabel($map['base'], $map['level']) . ' · ' . $scopeText . ' · ' . (count($regions) === 1 ? __('1 Gebiet') : __('{n} Gebiete', ['n' => count($regions)]))]);

$editorData = [
    'save' => url($adm . '/zuordnung'), 'sort' => url($adm . '/reihenfolge'), 'preview' => url($adm . '/vorschau'),
    'own' => $own, 'editable' => (bool) $editable,
    'regions' => array_map(fn($r) => ['id' => $r['id'], 'key' => $r['key'], 'name' => $r['name'], 'color' => $color($r), 'locked' => $locked[(int) $r['id']] ?? null, 'draft' => !empty($r['draft'])], $regions),
    'total' => count($geo['units']),
    'paintSave' => url($adm . '/farben'), 'paint' => (object) ($map['paint']['u'] ?? []),
    'raw' => (object) array_column(array_map(fn($r) => ['k' => (string) $r['key'], 'v' => ['c' => (string) $r['color'], 'd' => (string) $r['color_dark']]], $regions), 'v', 'k'),
    'swatches' => (object) array_combine($swKeys = array_map('strval', array_keys(array_diff_key(Colors::options(), ['' => 1, 'own' => 1]))), array_map(fn($k) => Colors::approx($k, $kitLight), $swKeys)),
    // Arbeitskarte „Dunkel“: Dunkel-Werte der Gebiete (wie die Website) und der wählbaren Farben, Grundfarben des Kits im Dunkeln
    'dark' => (object) array_column(array_map(fn($r) => ['k' => (string) $r['key'], 'v' => Colors::approxDark($effs[(string) $r['key']], (string) $r['color_dark'], $kitDark)], $regions), 'v', 'k'),
    'swatchesDark' => (object) array_combine($swKeys, array_map(fn($k) => Colors::approxDark($k, '', $kitDark), $swKeys)),
    'kitDark' => ['bg' => (string) ($kitDark['bg'] ?? '#16191d'), 'surface' => (string) ($kitDark['surface'] ?? '#22272d'), 'line' => (string) ($kitDark['line'] ?? '#3a4149')],
    'tokens' => $own ? (object) array_diff_key(Colors::options(), ['own' => 1, '' => 1]) : (object) [],
    'colorField' => !$own && $table && ($map['binding']['color'] ?? '') !== '' ? \Core\Data\Tables::label((array) \Core\Data\Tables::field($table, (string) $map['binding']['color'])) : null,
    'canName' => $own,
    'owner' => (object) $geo['owner'], 'names' => (object) $geo['names'],
    't' => ['assigned' => __('{unit} → {region}'), 'released' => __('{unit} ist keinem Gebiet mehr zugeordnet'), 'saved' => __('Zuordnung gespeichert.'),
        'unsaved' => __('Nicht gespeicherte Änderungen'), 'error' => __('Speichern fehlgeschlagen.'), 'none' => __('kein Gebiet'), 'leave' => __('Änderungen verwerfen?'),
        'locked' => __('{unit} gehört zu „{region}“ – {reason}'), 'moved' => __('„{name}“ an Position {pos} von {n}'), 'sortError' => __('Reihenfolge nicht gespeichert.'),
        'saving' => __('Wird gespeichert …'), 'pick' => __('Gewählt: {region}'), 'free' => __('{n} {nouns} ohne Gebiet'), 'nouns' => $nouns,
        'nothing' => __('Erst unter „Gebiete“ ein Gebiet wählen.'), 'undo' => __('Rückgängig: {n} Änderung(en)'), 'hits' => __('{n} Treffer auf der Karte markiert'),
        'ownColor' => __('eigene Farbe'), 'autoColor' => __('automatisch'), 'remove' => __('entfernen'), 'removeColor' => __('Eigene Farbe von {unit} entfernen'),
        'painted' => __('{unit} eingefärbt'), 'unpainted' => __('{unit}: eigene Farbe entfernt'),
        'whereField' => __('Wird im Eintrag gespeichert (Feld „{field}“).'), 'whereMap' => __('Wird in der Karte gespeichert (die Tabelle hat kein Farbfeld).'),
        'contrast' => __('Kontrast der Namen: {ratio}'), 'low' => __('unter 4,5:1'),
        'zoomOn' => __('Zoomen an: Scrollrad, zwei Finger oder −/+; Ziehen verschiebt, Klick ordnet zu.'), 'zoomOff' => __('Zoomen aus: Ziehen malt wieder, der Ausschnitt bleibt.')],
];
?>
<?php if ($geo['missing']): ?>
<p class="adm-flash adm-flash--warning" role="status"><?= e(__('Kartendaten fehlen für: {list}.', ['list' => implode(', ', array_map(fn($s) => Bases::LAENDER[$s] ?? $s, $geo['missing']))])) ?>
  <a href="<?= e(url(G::ADMIN . '/kartendaten')) ?>"><?= e(__('Kartendaten laden')) ?></a></p>
<?php endif; ?>
<?php // „In deiner Nähe“ (Core): Orte unterhalb der Kreisebene (z. B. Gevelsberg) findet die Karte nur mit Gemeindedaten der Länder im Ausschnitt
$nearMissing = [];
if (($map['source'] ?? 'own') === 'table' && $map['level'] !== 'gemeinden') Bases::files($map['base'], 'gemeinden', (array) $map['scope'], $nearMissing);
if ($nearMissing && (can('settings.edit') || can(G::PERM))): ?>
<form class="adm-flash adm-flash--info" method="post" action="<?= e(url(G::ADMIN . '/kartendaten')) ?>">
  <?= csrf_field() ?><input type="hidden" name="do" value="install"><?php foreach ($nearMissing as $sn): ?><input type="hidden" name="parts[]" value="<?= e((string) $sn) ?>"><?php endforeach; ?>
  <p><?= e(__('Für Orte unterhalb der Kreisebene (z. B. „In deiner Nähe“ mit einem Gemeindenamen) Gemeindedaten laden: {list}.', ['list' => implode(', ', array_map(fn($s) => Bases::LAENDER[$s] ?? $s, $nearMissing))])) ?></p>
  <button class="adm-btn adm-btn--small" type="submit"><?= icon('download-simple') ?> <?= e(__('Gemeindedaten laden')) ?></button>
</form>
<?php endif; ?>
<?php if ($geo['unmatched']): ?>
<div class="adm-flash adm-flash--warning" role="status"><p><?= e(__('Einige Angaben passen zu keiner Fläche dieser Karte:')) ?></p><ul>
  <?php foreach ($geo['unmatched'] as $k => $list): ?><li><?= e(($byKey[$k]['name'] ?? $k) . ': ' . implode(', ', array_slice($list, 0, 12)) . (count($list) > 12 ? ' …' : '')) ?></li><?php endforeach; ?>
</ul></div>
<?php endif; ?>

<div class="gk-tabs" role="tablist" aria-label="<?= e(__('Bereiche der Karte')) ?>" data-gk-tabs hidden>
  <?php foreach (['gebiete' => [__('Gebiete'), 'map-trifold'], 'farben' => [__('Farben'), 'palette'], 'darstellung' => [__('Aussehen und Namen'), 'paint-brush'], 'test' => [__('Live-Test'), 'play'], 'einstellungen' => [__('Einstellungen'), 'gear-six']] as $tk => [$tl, $ti]): ?>
  <button type="button" role="tab" id="gk-tab-<?= e($tk) ?>" aria-controls="<?= e($tk) ?>" aria-selected="false" tabindex="-1" data-gk-tab="<?= e($tk) ?>"><?= icon($ti) ?> <?= e($tl) ?></button>
  <?php endforeach; ?>
</div>

<div class="gk-panel" id="gebiete" role="tabpanel" aria-labelledby="gk-tab-gebiete" data-gk-panel="gebiete">
<div class="gk-ed" id="gk-gebiete">
  <section class="adm-card gk-ed__map" aria-labelledby="gk-ed-h">
    <div class="gk-ed__head">
      <h2 id="gk-ed-h"><?= e($own ? __('Gebiete bilden') : __('Gebiete aus der Datentabelle')) ?></h2>
    </div>
    <?php ob_start(); // Arbeitskarte mit Werkzeugleiste – wandert zwischen den Reitern „Gebiete“ und „Farben“ (eine Karte, ein Stand) ?>
    <div class="gk-mapblock" data-gk-mapblock>
    <div class="gk-ed__head gk-mapbar">
      <?php if ($editable && $free): ?>
      <div class="gk-seg gk-seg--small" role="group" aria-label="<?= e(__('Ansicht der Arbeitskarte')) ?>">
        <button type="button" data-gk-zoom="full" aria-pressed="true"><?= icon('corners-out') ?> <?= e(__('Ganze Karte')) ?></button>
        <button type="button" data-gk-zoom="regions" aria-pressed="false"><?= icon('crop') ?> <?= e(__('Auf die Gebiete')) ?></button>
      </div>
      <div class="gk-seg gk-seg--small" role="group" aria-label="<?= e(__('Farbschema der Arbeitskarte')) ?>">
        <button type="button" data-gk-wscheme="light" aria-pressed="true"><?= e(__('Hell')) ?></button>
        <button type="button" data-gk-wscheme="dark" aria-pressed="false"><?= e(__('Dunkel')) ?></button>
      </div>
      <button type="button" class="adm-btn adm-btn--small gk-zoomtoggle" data-gk-zoomtoggle aria-pressed="false" title="<?= e(__('Zoomen mit Scrollrad, zwei Fingern oder −/+; Ziehen verschiebt die Karte, Klick ordnet weiter zu')) ?>"><?= icon('magnifying-glass-plus') ?> <?= e(__('Zoomen')) ?></button>
      <span class="gk-zoomtools" data-gk-zoomtools hidden>
        <button type="button" class="adm-btn adm-btn--small adm-btn--ghost" data-gk-zstep="out" aria-label="<?= e(__('Herauszoomen')) ?>">−</button>
        <button type="button" class="adm-btn adm-btn--small adm-btn--ghost" data-gk-zstep="in" aria-label="<?= e(__('Hineinzoomen')) ?>">+</button>
        <button type="button" class="adm-btn adm-btn--small adm-btn--ghost" data-gk-zstep="fit"><?= e(__('Einpassen')) ?></button>
      </span>
      <div class="gk-ed__tools" role="group" aria-label="<?= e(__('Bearbeiten')) ?>">
        <button type="button" class="adm-btn adm-btn--small adm-btn--ghost" data-gk-undo disabled title="<?= e(__('Rückgängig (⌘Z / Strg+Z)')) ?>"><?= icon('arrow-u-up-left') ?> <span class="adm-sr"><?= e(__('Rückgängig')) ?></span></button>
        <button type="button" class="adm-btn adm-btn--small adm-btn--ghost" data-gk-redo disabled title="<?= e(__('Wiederholen (⇧⌘Z / Strg+Y)')) ?>"><?= icon('arrow-u-up-right') ?> <span class="adm-sr"><?= e(__('Wiederholen')) ?></span></button>
      </div>
      <?php endif; ?>
    </div>
    <?php $mapbar = ob_get_clean(); ?>
    <?php if ($editable && $free): ?>
    <p class="gk-ed__how" data-gk-how><?= icon('cursor') ?> <span><?= __('Unter „Gebiete“ ein <b>Gebiet wählen</b>, dann auf die Flächen klicken oder mit gedrückter Maustaste darüber malen. Klick auf eine Fläche des gewählten Gebiets gibt sie frei.') ?></span>
      <span class="gk-ed__keys"><kbd>Alt</kbd>+<?= e(__('Klick')) ?> <?= e(__('freigeben')) ?> · <kbd>⇧</kbd>+<?= e(__('Klick')) ?> <?= e(__('Gebiet der Fläche wählen')) ?></span></p>
    <?php if (!$own): ?>
    <p class="adm-muted gk-ed__note"><?= icon('info') ?> <?= e(__('Speichern ändert das Feld „{field}“ der betroffenen Einträge – mit Version und Eintrag im Protokoll, wie beim Bearbeiten in der Datentabelle. Der Status der Einträge bleibt.', ['field' => $table ? \Core\Data\Tables::label((array) \Core\Data\Tables::field($table, (string) $map['binding']['units'])) : ''])) ?></p>
    <?php endif; ?>
    <?php elseif ($own): ?>
    <p class="adm-muted"><?= e(__('Legen Sie zuerst unter „Gebiete“ ein Gebiet an – danach klicken Sie seine Flächen auf der Karte an.')) ?></p>
    <?php elseif ($table && $assignReason !== null): ?>
    <p class="adm-muted gk-ed__note"><?= icon('lock') ?> <?= e(__('Zuordnung per Klick nicht möglich: {reason} Die Flächen pflegen Sie dann in den Einträgen.', ['reason' => $assignReason])) ?></p>
    <?php elseif ($table && $regions): ?>
    <p class="adm-muted gk-ed__note"><?= icon('lock') ?> <?= e(__('Keinen der Einträge darf Ihre Rolle ändern.')) ?></p>
    <?php elseif ($table): ?>
    <p class="adm-muted"><?= e(__('Legen Sie unter „Gebiete“ ein Gebiet an – danach klicken Sie seine Flächen auf der Karte an.')) ?></p>
    <?php endif; ?>
    <div data-gk-mapslot="gebiete">
    <?= $mapbar ?>
    <div class="gk-ed__canvas" data-gk-canvas>
      <svg class="gk-edsvg<?= $editable && $free ? '' : ' is-readonly' ?>" viewBox="0 0 <?= (int) $geo['w'] ?> <?= (int) $geo['h'] ?>" aria-hidden="true" focusable="false" data-gk-svg>
        <?php foreach ($geo['units'] as $u => $d): $k = $geo['owner'][$u] ?? null; ?>
        <path d="<?= $d ?>" fill-rule="evenodd" data-u="<?= e($u) ?>" class="gk-u<?= $k ? '' : ' is-free' ?>"<?= $k && isset($byKey[$k]) ? ' style="fill:' . e($color($byKey[$k])) . '"' : '' ?>><title><?= e(($geo['names'][$u] ?? $u) . ' – ' . ($k && isset($byKey[$k]) ? $byKey[$k]['name'] : __('kein Gebiet'))) ?></title></path>
        <?php endforeach; ?>
      </svg>
      <div class="gk-ed__tip" data-gk-tip hidden></div>
    </div>
    <p class="gk-ed__legend"><span class="gk-ed__sw is-free"></span><?= e(__('kein Gebiet')) ?> · <span class="gk-ed__sw is-changed"></span><?= e(__('geändert, noch nicht gespeichert')) ?> · <span data-gk-free-count><?= e(__('{n} {nouns} ohne Gebiet', ['n' => count($geo['units']) - count($geo['owner']), 'nouns' => $nouns])) ?></span></p>
    </div>
    </div>
  </section>

  <aside class="gk-ed__side">
    <section class="adm-card">
      <h2 id="gk-regions-h"><?= e(__('Gebiete')) ?></h2>
      <?php if (!$own && !$table): ?>
      <p class="adm-muted"><?= e(__('Wählen Sie unter „Einstellungen“ eine Datentabelle und das Feld mit den Flächen.')) ?></p>
      <?php else: ?>
      <?php if (!$own): ?><p class="adm-muted f-help"><?= e(__('Jedes Gebiet ist ein Eintrag der Tabelle „{table}“. Auf der Website erscheinen nur veröffentlichte.', ['table' => $table['name']])) ?></p><?php endif; ?>
      <?php if ($own && count($regions) > 1): ?><p class="adm-muted f-help" id="gk-sort-help"><?= e(__('Reihenfolge: ziehen, Pfeil-Knöpfe oder Alt+Pfeil. Sie gilt für Liste und Legende auf der Website und für die automatischen Farben.')) ?></p><?php endif; ?>
      <ol class="gk-ed__regions" role="radiogroup" aria-labelledby="gk-regions-h"<?= $own ? ' data-gk-sort' : '' ?><?= $own && count($regions) > 1 ? ' aria-describedby="gk-sort-help"' : '' ?>>
        <?php foreach ($regions as $i => $r): $lk = $locked[(int) $r['id']] ?? null; $cnt = count($geo['unitsOf'][$r['key']] ?? []); ?>
        <li class="gk-ed__reg<?= $pick === $r['id'] || $editRegion === $r['id'] ? ' is-open' : '' ?>" data-id="<?= (int) $r['id'] ?>"<?= $own && count($regions) > 1 ? ' draggable="true"' : '' ?>>
          <?php if ($own && count($regions) > 1): ?><span class="gk-ed__grip" aria-hidden="true" title="<?= e(__('Ziehen zum Sortieren')) ?>"><?= icon('dots-six-vertical') ?></span><?php endif; ?>
          <label class="gk-pot"><input type="radio" name="gk-active" value="<?= (int) $r['id'] ?>" data-gk-pot<?= ($pick ?: ($free[0]['id'] ?? 0)) === $r['id'] ? ' checked' : '' ?><?= $lk || !$editable ? ' disabled' : '' ?>>
            <span class="gk-ed__sw" data-gk-sw="<?= (int) $r['id'] ?>" style="background:<?= e($color($r)) ?>"></span>
            <span class="gk-pot__name"><?= e($r['name']) ?></span>
            <span class="gk-pot__n" data-gk-count="<?= (int) $r['id'] ?>"><?= $cnt ?></span></label>
          <span class="gk-ed__acts">
            <?php if (!empty($r['draft'])): ?><span class="adm-badge" title="<?= e(__('Entwurf – erscheint auf der Website erst nach dem Veröffentlichen')) ?>"><?= e(__('Entwurf')) ?></span>
              <?php if ($canPublish && !$lk): ?><form method="post" action="<?= e(url($adm . '/eintrag/' . (int) $r['id'] . '/veroeffentlichen')) ?>" data-gk-publish><?= csrf_field() ?><button class="adm-btn adm-btn--small"><?= e(__('Veröffentlichen')) ?></button></form><?php endif; ?>
            <?php endif; ?>
            <?php if ($lk): ?><span class="gk-ed__lock" title="<?= e($lk) ?>"><?= icon('lock') ?><span class="adm-sr"><?= e($lk) ?></span></span><?php endif; ?>
            <a class="adm-btn adm-btn--small adm-btn--ghost" href="<?= e($own ? url($adm . '?gebiet=' . $r['id'] . '#gk-gebiet') : \Core\Data\EntryEdit::adminUrl($table, ['id' => $r['id']])) ?>" title="<?= e($own ? __('Angaben bearbeiten') : __('Eintrag bearbeiten')) ?>"><?= icon('pencil-simple') ?><span class="adm-sr"><?= e(__('„{name}“ bearbeiten', ['name' => $r['name']])) ?></span></a>
            <?php if ($own && count($regions) > 1): ?>
            <span class="gk-ed__move">
              <button type="button" class="adm-btn adm-btn--small adm-btn--ghost" data-gk-move="-1" aria-label="<?= e(__('„{name}“ nach oben', ['name' => $r['name']])) ?>"<?= $i === 0 ? ' disabled' : '' ?>><?= icon('arrow-up') ?></button>
              <button type="button" class="adm-btn adm-btn--small adm-btn--ghost" data-gk-move="1" aria-label="<?= e(__('„{name}“ nach unten', ['name' => $r['name']])) ?>"<?= $i === count($regions) - 1 ? ' disabled' : '' ?>><?= icon('arrow-down') ?></button>
            </span>
            <?php endif; ?>
          </span>
        </li>
        <?php endforeach; ?>
      </ol>
      <span class="adm-sr" data-gk-sort-status role="status" aria-live="polite"></span>
      <?php if ($own): ?>
      <form method="post" action="<?= e(url($adm . '/gebiet')) ?>" class="gk-ed__new" data-gk-new>
        <?= csrf_field() ?>
        <div class="f"><label for="gk-newname"><?= e(__('Neues Gebiet')) ?></label><input id="gk-newname" name="g[name]" maxlength="160" required placeholder="<?= e(__('Name, z. B. Region Nord')) ?>"></div>
        <button class="adm-btn adm-btn--small"><?= icon('plus') ?> <?= e(__('Anlegen')) ?></button>
      </form>
      <?php elseif ($canCreate): ?>
      <form method="post" action="<?= e(url($adm . '/eintrag')) ?>" class="gk-ed__new" data-gk-new>
        <?= csrf_field() ?>
        <div class="f"><label for="gk-newname"><?= e(__('Neues Gebiet')) ?></label><input id="gk-newname" name="name" maxlength="160" required placeholder="<?= e(__('Name, z. B. Regionalgruppe Nord')) ?>"></div>
        <?php if (($map['binding']['color'] ?? '') !== ''): ?><div class="f gk-ed__newcolor"><label for="gk-newcolor"><?= e(__('Farbe')) ?></label><input id="gk-newcolor" name="color" type="color" value="#5b8c5a"></div><?php endif; ?>
        <button class="adm-btn adm-btn--small"><?= icon('plus') ?> <?= e(__('Anlegen')) ?></button>
        <p class="f-help gk-ed__newhelp"><?= e(__('Legt einen Eintrag als Entwurf an. Weitere Angaben (Bild, Kontakt …) über „Eintrag bearbeiten“.')) ?></p>
      </form>
      <?php endif; ?>
      <?php endif; ?>
    </section>
    <?php if ($regions && ($own || $table)): ?>
    <section class="adm-card gk-insp" data-gk-insp-g aria-labelledby="gk-insp-h">
      <h2 id="gk-insp-h"><?= e(__('Gewähltes Gebiet')) ?>: <span data-gk-insp-title></span></h2>
      <?php if ($own): ?>
      <div class="f"><label for="gk-insp-name"><?= e(__('Name')) ?></label><input id="gk-insp-name" maxlength="160" data-gk-insp-name></div>
      <?php endif; ?>
      <p class="f-help"><?= __('Farben wählen Sie im Reiter <a href="#farben">Farben</a>.') ?></p>
      <p class="gk-insp__more"><a data-gk-insp-more href="#"><?= icon('pencil-simple') ?> <?= e($own ? __('Weitere Angaben: Link, Infotext, Bild, Kontakt') : __('Eintrag bearbeiten: Link, Infotext, Bild, Kontakt')) ?></a></p>
    </section>
    <?php endif; ?>
    <?php if ($editable && $free): ?>
    <section class="adm-card gk-ed__units">
      <h2 id="gk-units-h"><?= e($nouns) ?></h2>
      <div class="f"><label for="gk-q"><?= e(__('{noun} suchen', ['noun' => $noun])) ?></label><input id="gk-q" type="search" data-gk-q autocomplete="off" placeholder="<?= e(__('Name oder Schlüssel – wird auf der Karte markiert')) ?>"></div>
      <p class="adm-muted f-help" data-gk-list-help><?= e(__('Knopf gedrückt = gehört zum gewählten Gebiet. Rechts steht, wozu die Fläche jetzt gehört.')) ?></p>
      <ul class="gk-ed__ulist" aria-labelledby="gk-units-h" data-gk-list>
        <?php foreach ($geo['names'] as $u => $name): $k = $geo['owner'][$u] ?? null; $lk = $k && isset($byKey[$k]) && isset($locked[(int) $byKey[$k]['id']]); ?>
        <li data-name="<?= e(mb_strtolower($name . ' ' . $u)) ?>"><button type="button" class="gk-urow" data-u="<?= e((string) $u) ?>" aria-pressed="false"<?= $lk ? ' disabled' : '' ?>><span class="gk-urow__name"><?= e($name) ?></span> <span class="gk-urow__own" data-own><?= $lk ? icon('lock') . ' ' : '' ?><?= e($k && isset($byKey[$k]) ? $byKey[$k]['name'] : __('kein Gebiet')) ?></span></button></li>
        <?php endforeach; ?>
      </ul>
    </section>
    <?php endif; ?>
  </aside>
</div>
<script type="application/json" id="gk-ed-data"><?= json_encode($editorData, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>

<?php if ($own && $editRegion && ($reg = $byKey['r' . $editRegion] ?? null)):
    $isOwn = $reg['color'] !== '' && $reg['color'][0] === '#';
    // Name und Farbe stehen seit 0.10.0 nur im Seitenfeld „Gewähltes Gebiet“ (Reiter Gebiete) – hier die übrigen Angaben
    $fields = [
        ['name' => 'link', 'label' => __('Link (z. B. Seite des Gebiets)'), 'type' => 'link', 'width' => 'half'],
        ['name' => 'media_id', 'label' => __('Bild'), 'type' => 'media', 'width' => 'half'],
        ['name' => 'text', 'label' => __('Infotext'), 'type' => 'richtext'],
        ['name' => 'contact', 'label' => __('Kontakt'), 'type' => 'textarea', 'max' => 2000, 'width' => 'half', 'help' => __('Mehrzeilig, z. B. Ansprechperson, E-Mail, Telefon.')],
        ['name' => 'units', 'label' => __('Flächen (Schlüssel)'), 'type' => 'textarea', 'width' => 'half', 'help' => __('Amtliche Schlüssel, durch Komma getrennt – wird beim Klicken auf die Karte automatisch gepflegt.')],
    ];
    $vals = ['name' => $reg['name'], 'color' => $isOwn ? 'own' : $reg['color'], 'own_color' => $isOwn ? strtoupper($reg['color']) : '',
        'color_dark' => $isOwn && $reg['color_dark'] !== '' ? strtoupper($reg['color_dark']) : '', 'link' => $reg['link'],
        'text' => $reg['text'], 'media_id' => $reg['media_id'], 'contact' => $reg['contact'], 'units' => implode(', ', $reg['units'])];
?>
<section class="adm-card" id="gk-gebiet">
  <h2><?= e(__('Weitere Angaben zu „{name}“', ['name' => $reg['name']])) ?></h2>
  <p class="adm-muted"><?= e(__('Name und Farbe ändern Sie oben im Seitenfeld „Gewähltes Gebiet“.')) ?></p>
  <form method="post" action="<?= e(url($adm . '/gebiet')) ?>" novalidate>
    <?= csrf_field() ?><input type="hidden" name="g[id]" value="<?= (int) $reg['id'] ?>">
    <input type="hidden" name="g[name]" value="<?= e($reg['name']) ?>"><input type="hidden" name="g[color]" value="<?= e($isOwn ? 'own' : $reg['color']) ?>">
    <input type="hidden" name="g[own_color]" value="<?= e($isOwn ? $reg['color'] : '') ?>"><input type="hidden" name="g[color_dark]" value="<?= e($reg['color_dark']) ?>">
    <div class="adm-fields"><?= Fields::renderForm($fields, $vals, [], 'g') ?></div>
    <div class="adm-savebar"><button class="adm-btn adm-btn--primary"><?= e(__('Angaben speichern')) ?></button></div>
  </form>
  <form method="post" action="<?= e(url($adm . '/gebiet/' . (int) $reg['id'] . '/loeschen')) ?>" data-confirm="<?= e(__('Gebiet „{name}“ löschen? Seine Flächen sind danach keinem Gebiet zugeordnet.', ['name' => $reg['name']])) ?>">
    <?= csrf_field() ?><button class="adm-btn adm-btn--small adm-btn--ghost"><?= e(__('Gebiet löschen')) ?></button>
  </form>
</section>
<?php endif; ?>
</div>

<?php
// Grundkarte und Linien (seit 0.11.0): Automatisch, Farben des Kits oder eigene Farbe (hell/dunkel); die versteckten Felder gehen in den Entwurf
$baseColor = function (string $part, string $label, string $auto, string $attr = '') use ($map, $kitLight): string {
    $c = (string) $map['options'][$part . '_c'];
    $dk = (string) $map['options'][$part . '_d'];
    $own = $c !== '' && $c[0] === '#';
    $sw = fn(string $v, string $title, bool $on, string $inner, string $style = ''): string => '<label class="gk-bc__sw" title="' . e($title) . '"' . ($style !== '' ? ' style="background:' . e($style) . '"' : '') . '>'
        . '<input type="radio" name="gk-bc-' . $part . '" value="' . e($v) . '"' . ($on ? ' checked' : '') . '>' . $inner . '<span class="adm-sr">' . e($title) . '</span></label>';
    $h = '<fieldset class="gk-bc" data-gk-bc' . $attr . '><legend>' . e($label) . '</legend><input type="hidden" data-gk-look-f="' . $part . '_c" value="' . e($c) . '"><input type="hidden" data-gk-look-f="' . $part . '_d" value="' . e($dk) . '">'
        . '<div class="gk-bc__row">' . $sw('', $auto, $c === '', '<span aria-hidden="true">' . e(__('Auto')) . '</span>');
    foreach (Colors::baseTokens() as $k => $l) $h .= $sw($k, $l, $c === $k, '', Colors::baseHex($k, $kitLight, '#cccccc'));
    $h .= $sw('own', __('Eigene Farbe …'), $own, icon('eyedropper')) . '</div>'
        . '<div class="gk-bc__own" data-gk-bc-own' . ($own ? '' : ' hidden') . '><label class="gk-painttool__c">' . e(__('hell')) . ' <input type="color" data-gk-bc-c value="' . e($own ? $c : '#9aa5b1') . '"></label>'
        . '<label class="gk-painttool__c">' . e(__('im Dunkeln')) . ' <input type="color" data-gk-bc-d value="' . e($dk ?: ($own ? $c : '#4a545e')) . '"' . ($dk === '' ? ' disabled' : '') . '> <span class="gk-lab-check"><input type="checkbox" data-gk-bc-auto' . ($dk === '' ? ' checked' : '') . '> ' . e(__('automatisch')) . '</span></label></div></fieldset>';
    return $h;
};
?>
<div class="gk-panel" id="farben" role="tabpanel" aria-labelledby="gk-tab-farben" data-gk-panel="farben">
<div class="gk-ed">
  <section class="adm-card gk-ed__map" aria-labelledby="gk-col-h">
    <div class="gk-ed__head"><h2 id="gk-col-h"><?= e(__('Farben')) ?></h2></div>
    <p class="gk-ed__how" data-gk-colhow><?= icon('palette') ?> <span><?= __('Klick auf ein Gebiet der Karte wählt es rechts aus. Im Unterreiter <b>Flächen</b> färben Sie einzelne Flächen ein – Klick oder Malen, <kbd>Alt</kbd>+Klick entfernt die Farbe.') ?></span></p>
    <div data-gk-mapslot="farben"></div>
    <div class="gk-basebig" data-gk-basewrap hidden>
      <div class="gk-ed__head gk-mapbar"><div class="gk-seg gk-seg--small" role="group" aria-label="<?= e(__('Farbschema der Vorschau')) ?>">
        <button type="button" data-gk-wscheme="light" aria-pressed="true"><?= e(__('Hell')) ?></button><button type="button" data-gk-wscheme="dark" aria-pressed="false"><?= e(__('Dunkel')) ?></button></div>
        <span class="adm-muted"><?= e(__('Vorschau wie auf der Website')) ?></span></div>
      <div class="gk-prevbox" data-gk-preview data-gk-basebox data-light="<?= e(Preview::vars($kitLight)) ?>" data-dark="<?= e(Preview::vars($kitDark)) ?>" style="<?= e(Preview::vars($kitLight)) ?>"></div>
    </div>
  </section>
  <aside class="gk-ed__side">
    <section class="adm-card gk-colorcard" data-gk-ctabs>
      <div class="gk-seg gk-seg--small gk-ctabs" role="tablist" aria-label="<?= e(__('Farben')) ?>">
        <button type="button" role="tab" id="gk-ct-gebiete" aria-controls="gk-cp-gebiete" data-gk-ctab="gebiete" aria-selected="true"><?= e(__('Gebiete')) ?></button>
        <button type="button" role="tab" id="gk-ct-karte" aria-controls="gk-cp-karte" data-gk-ctab="karte" aria-selected="false" tabindex="-1"><?= e(__('Grundkarte und Linien')) ?></button>
        <?php if ($editable): ?><button type="button" role="tab" id="gk-ct-flaechen" aria-controls="gk-cp-flaechen" data-gk-ctab="flaechen" aria-selected="false" tabindex="-1"><?= e(__('Flächen')) ?></button><?php endif; ?>
      </div>
      <div class="gk-cpanel" role="tabpanel" id="gk-cp-gebiete" aria-labelledby="gk-ct-gebiete" data-gk-cpanel="gebiete">
    <?php if ($regions && ($own || $table)): ?>
    <section class="gk-insp gk-colors" data-gk-insp aria-labelledby="gk-cregs-h">
      <h2 id="gk-cregs-h"><?= e(__('Farbe der Gebiete')) ?></h2>
      <ul class="gk-cregs" role="radiogroup" aria-labelledby="gk-cregs-h" data-gk-cregs>
        <?php foreach ($regions as $r): ?><li><button type="button" role="radio" aria-checked="false" data-gk-creg="<?= (int) $r['id'] ?>"><span class="gk-ed__sw" data-gk-sw="<?= (int) $r['id'] ?>" style="background:<?= e($color($r)) ?>"></span><span class="gk-cregs__name"><?= e($r['name']) ?></span><span class="gk-cregs__c" data-gk-cname="<?= (int) $r['id'] ?>"></span></button></li><?php endforeach; ?>
      </ul>
      <h3 class="gk-insp__h"><span data-gk-insp-title></span></h3>
      <div class="f"><label for="gk-insp-color"><?= e(__('Farbe')) ?></label>
        <div class="gk-insp__color">
          <span class="gk-ed__sw gk-insp__sw" data-gk-insp-sw></span>
          <span class="gk-insp__cname" data-gk-insp-cname></span>
          <select id="gk-insp-color" data-gk-insp-color hidden>
            <option value=""><?= e(__('Automatisch (Palette)')) ?></option>
            <?php if ($own): foreach (array_diff_key(Colors::options(), ['own' => 1, '' => 1]) as $k => $l): ?><option value="<?= e((string) $k) ?>"><?= e($l) ?></option><?php endforeach; endif; ?>
            <option value="own"><?= e(__('Eigene Farbe …')) ?></option>
          </select>
        </div>
        <div class="gk-swpick" role="radiogroup" aria-label="<?= e(__('Farbe')) ?>" data-gk-swpick>
          <button type="button" role="radio" aria-checked="false" data-v="" class="gk-swpick__auto" title="<?= e(__('Automatisch (Palette)')) ?>"><span><?= e(__('Auto')) ?></span><span class="adm-sr"><?= e(__('Automatisch (Palette)')) ?></span></button>
          <?php if ($own): $gi = 0; foreach (array_diff_key(Colors::options(), ['own' => 1, '' => 1]) as $k => $l):
              $grp = str_starts_with((string) $k, 'p') && ctype_digit(substr((string) $k, 1)) ? 'pal' : 'kit';
              if ($grp === 'kit' && $gi === 0) { echo '<span class="gk-swpick__h">' . e(__('Farben des Kits')) . '</span>'; $gi = 1; }
              if ($grp === 'pal' && $gi === 1) { echo '<span class="gk-swpick__h">' . e(__('Palette')) . '</span>'; $gi = 2; } ?><button type="button" role="radio" aria-checked="false" data-v="<?= e((string) $k) ?>" title="<?= e($l) ?>" style="background:<?= e(Colors::approx((string) $k, $kitLight)) ?>"><span class="adm-sr"><?= e($l) ?></span></button><?php endforeach; endif; ?>
          <button type="button" role="radio" aria-checked="false" data-v="own" class="gk-swpick__own" title="<?= e(__('Eigene Farbe …')) ?>"><?= icon('eyedropper') ?><span class="adm-sr"><?= e(__('Eigene Farbe …')) ?></span></button>
        </div></div>
      <div class="gk-insp__own" data-gk-insp-own hidden>
        <label class="gk-painttool__c"><?= e(__('hell')) ?> <input type="color" data-gk-insp-c></label>
        <label class="gk-painttool__c"><?= e(__('im Dunkeln')) ?> <input type="color" data-gk-insp-d disabled> <span class="gk-lab-check"><input type="checkbox" data-gk-insp-dauto checked> <?= e(__('automatisch')) ?></span></label>
      </div>
      <p class="f-help" data-gk-insp-where></p>
    </section>
    <section class="gk-pal" aria-labelledby="gk-pal-h">
      <h2 id="gk-pal-h"><?= e(__('Automatische Farben')) ?></h2>
      <div class="f"><label for="gk-palette"><?= e(__('Palette für Gebiete ohne eigene Farbe')) ?></label>
        <select id="gk-palette" data-gk-palette><?php foreach (Colors::presetOptions() as $k => $l): ?><option value="<?= e($k) ?>"<?= $k === $map['options']['palette'] ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
    </section>
    <?php endif; ?>
    <section class="gk-rule" aria-labelledby="gk-rule-h">
      <h2 id="gk-rule-h"><?= e(__('Welche Farbe gilt?')) ?></h2>
      <ol class="gk-rule__list">
        <li><b><?= e(__('Eigene Farbe einer Fläche')) ?></b> – <?= e(__('geht immer vor (z. B. eine Stadt hervorheben).')) ?></li>
        <li><b><?= e(__('Farbe des Gebiets')) ?></b> – <?= e(__('gilt für alle seine übrigen Flächen.')) ?></li>
        <li><b><?= e(__('Automatisch')) ?></b> – <?= e(__('Gebiete ohne eigene Farbe bekommen eine Farbe der Palette; Nachbarn nie dieselbe.')) ?></li>
      </ol>
    </section>
      </div>
      <div class="gk-cpanel" role="tabpanel" id="gk-cp-karte" aria-labelledby="gk-ct-karte" data-gk-cpanel="karte">
    <section class="gk-base" aria-label="<?= e(__('Grundkarte und Linien')) ?>" data-gk-base>
      <?= $baseColor('rest', __('Flächen ohne Gebiet'), __('Automatisch (grau, aus der Linienfarbe des Kits)'), ' data-gk-rest-c') ?>
      <?= $baseColor('edge', __('Rand der Gebiete'), __('Automatisch (Hintergrund des Kits)')) ?>
      <?= $baseColor('lines', __('Grenzen innerhalb der Gebiete'), __('Automatisch (wie der Rand)'), ' data-gk-lines-w') ?>
      <p class="f-help"><?= __('Stärke der Linien und welche Flächen erscheinen: Reiter <a href="#darstellung">Aussehen und Namen</a>.') ?></p>
    </section>
      </div>
    <?php if ($editable): ?>
      <div class="gk-cpanel" role="tabpanel" id="gk-cp-flaechen" aria-labelledby="gk-ct-flaechen" data-gk-cpanel="flaechen">
    <section class="gk-upaints" aria-labelledby="gk-up-h">
      <h2 id="gk-up-h"><?= e(__('Einzelne Flächen')) ?></h2>
      <button type="button" class="adm-btn adm-btn--small gk-zoomtoggle" data-gk-painttoggle aria-pressed="false" hidden><?= icon('paint-brush') ?> <?= e(__('Flächen einfärben')) ?></button>
      <div class="gk-painttool" data-gk-painttool hidden>
        <label class="gk-painttool__c"><?= e(__('Farbe')) ?> <input type="color" value="#d95f02" data-gk-paint-c></label>
        <label class="gk-painttool__c"><?= e(__('im Dunkeln')) ?> <input type="color" value="#d95f02" data-gk-paint-d disabled> <span class="gk-lab-check"><input type="checkbox" data-gk-paint-dauto checked> <?= e(__('automatisch')) ?></span></label>
      </div>
      <ul class="gk-uplist" data-gk-uplist></ul>
      <p class="adm-muted f-help" data-gk-upempty><?= e(__('Noch keine Fläche mit eigener Farbe.')) ?></p>
    </section>
      </div>
    <?php endif; ?>
    </section>
  </aside>
</div>
</div>

<?php
// Aussehen (seit 0.10.0 ein Reiter): eine Karte für alles – Beschriftungen ziehen und je Gebiet einstellen, dazu Ausschnitt, Flächen
// ohne Gebiet, Namen, Stil der Beschriftungen, Hover, Schatten, Farben. Jede Änderung zeichnet die Karte als Entwurf neu
// (POST …/beschriftung mit labels, texts, show, options); „Wie auf der Website“ zeigt dieselbe Karte mit Hover-Effekt.
$pole = $map['options']['label_mode'] === 'pole';
$o = $map['options'];
$labelData = [
    'save' => url($adm . '/beschriftung'), 'bound' => (bool) $labelBound, 'pole' => $pole,
    'labels' => (object) $map['labels'], 'info' => (object) $labelInfo,
    'regions' => array_values(array_map(fn($r) => ['key' => $r['key'], 'name' => $r['name'],
        'text' => $labelBound ? (string) ($r['label_field'] ?? '') : (string) ($map['labels'][$r['key']]['text'] ?? ''),
        'textLock' => $textLock[$r['key']] ?? null, 'has' => isset($geo['unitsOf'][$r['key']]) && $geo['unitsOf'][$r['key']] !== []], $labelRegions)),
    'defaults' => ['show' => (bool) $o['labels'], 'size' => $o['label_size'], 'style' => $o['label_style'], 'caps' => (bool) $o['label_caps']],
    't' => ['auto' => __('automatisch'), 'manual' => __('von Hand gesetzt'), 'posAuto' => __('Lage: automatisch'), 'posManual' => __('Lage: von Hand gesetzt'),
        'contrastL' => __('Kontrast hell: {ratio}'), 'contrastD' => __('im Dunkeln: {ratio}'), 'low' => __('unter 4,5:1'),
        'tight' => __('Passt nicht ganz in das Gebiet – Kurzname, Zeilenumbruch, kleinere Schrift oder Hinweislinie.'),
        'phone' => __('Auf schmalen Bildschirmen ausgeblendet (zu wenig Platz).'), 'phoneLeader' => __('Mit Hinweislinie: auf schmalen Bildschirmen ausgeblendet.'),
        'off' => __('Dieser Name ist ausgeblendet – die Karte zeigt ihn nur hier blass zum Bearbeiten. Einblenden: „Name: zeigen“ oder oben „Namen der Gebiete zeigen“.'), 'size' => __('Größe: {size}'), 'tone' => __('Schrift: {tone}'),
        'toneD' => __('dunkel'), 'toneL' => __('hell'), 'toneKit' => __('Schrift des Kits'), 'toneTag' => __('Etikett'), 'tonePillL' => __('Pill hell'), 'tonePillD' => __('Pill dunkel'),
        'moved' => __('„{name}“ verschoben'), 'saved' => __('Aussehen gespeichert.'), 'error' => __('Speichern fehlgeschlagen.'),
        'unsaved' => __('Nicht gespeicherte Änderungen'), 'saving' => __('Wird gespeichert …'), 'leave' => __('Änderungen verwerfen?'),
        'textLocked' => __('Text aus dem Eintrag – hier nicht änderbar: {reason}'), 'noArea' => __('Gebiet ohne Flächen – keine Beschriftung.'),
        'linkTo' => __('Würde öffnen: {url}'), 'noLink' => __('Dieses Gebiet hat keinen Link.'),
        'inherit' => __('Wie alle Gebiete: {value}'), 'own' => __('Eigene Einstellung'), 'reset' => __('zurücksetzen'),
        'shown' => __('zeigen'), 'hidden' => __('ausgeblendet'), 'yes' => __('ja'), 'no' => __('nein')],
];
$scheme = '<div class="gk-prev-switch" role="group" aria-label="' . e(__('Farbschema der Vorschau')) . '">'
    . '<button type="button" class="adm-btn adm-btn--small adm-btn--primary" data-gk-scheme="light" aria-pressed="true">' . e(__('Hell')) . '</button>'
    . '<button type="button" class="adm-btn adm-btn--small" data-gk-scheme="dark" aria-pressed="false">' . e(__('Dunkel')) . '</button></div>';
?>
<div class="gk-panel" id="darstellung" role="tabpanel" aria-labelledby="gk-tab-darstellung" data-gk-panel="darstellung">
<section class="adm-card gk-look-card" id="gk-darstellung" aria-labelledby="gk-look-h">
  <span id="gk-beschriftung"></span>
  <div class="gk-prev-head">
    <h2 id="gk-look-h"><?= e(__('Aussehen')) ?></h2>
    <?= $scheme ?>
  </div>
  <p class="adm-muted gk-look-lead"><?= e(__('Die Karte zeigt, was Besucher sehen – auch den Hover-Effekt beim Überfahren. Jede Änderung rechts wirkt sofort. Namen ziehen Sie an ihren Platz (oder Tab und Pfeiltasten); ein Klick auf ein Gebiet wählt es für „Gewähltes Gebiet“.')) ?>
    <?php if (!$darkOn): ?><span data-gk-darknote hidden><?= e(__('Der Dunkelmodus ist für diese Website aus (Design) – Besucher sehen die Karte immer hell.')) ?></span><?php endif; ?></p>
  <?php if (!$pole): ?>
  <div class="adm-flash adm-flash--info gk-lab-legacy" role="note"><p><?= e(__('Diese Karte nutzt die bisherige Lage der Namen (vor Version 0.3.0), damit sie auf der Website unverändert bleibt. „Automatisch neu setzen“ verwendet die neue Berechnung (Mitte der größten freien Fläche des Gebiets), passt die Schriftgröße auf dem Telefon an und blendet dort Namen ohne Platz aus.')) ?></p></div>
  <?php endif; ?>
  <div class="gk-look">
    <div class="gk-look__map">
      <div class="gk-prevbox gk-labbox" data-gk-preview data-gk-labbox data-light="<?= e(Preview::vars($kitLight)) ?>" data-dark="<?= e(Preview::vars($kitDark)) ?>" style="<?= e(Preview::vars($kitLight)) ?>"><?= $labelBox ?></div>
    </div>
    <div class="gk-look__panel" data-gk-look>
      <fieldset class="gk-fit" aria-describedby="gk-fit-h"><legend><?= e(__('Ausschnitt')) ?></legend>
        <div class="gk-seg">
          <label><input type="radio" name="gk-fit" value="scope" data-gk-look-f="fit"<?= $o['fit'] !== 'regions' ? ' checked' : '' ?>><span><?= icon('globe') ?> <?= e(__('Ganze Karte')) ?></span></label>
          <label><input type="radio" name="gk-fit" value="regions" data-gk-look-f="fit"<?= $o['fit'] === 'regions' ? ' checked' : '' ?>><span><?= icon('crop') ?> <?= e(__('Nur die Gebiete')) ?></span></label>
        </div>
        <p class="f-help" id="gk-fit-h"><?= e(__('„Nur die Gebiete“ schneidet die Karte auf die zugeordneten Flächen zu – z. B. ein paar Städte auf einer Deutschlandkarte.')) ?></p>
        <?php $rm = $o['rest'] ? 'all' : (!empty($o['gaps']) ? 'gaps' : 'none'); ?>
        <p class="gk-fit__sub" id="gk-rest-l"><?= e(__('Flächen ohne Gebiet')) ?></p>
        <div class="gk-seg" role="radiogroup" aria-labelledby="gk-rest-l">
          <label><input type="radio" name="gk-restmode" value="all" data-gk-look-f="restmode"<?= $rm === 'all' ? ' checked' : '' ?>><span><?= e(__('Alle')) ?></span></label>
          <label><input type="radio" name="gk-restmode" value="gaps" data-gk-look-f="restmode"<?= $rm === 'gaps' ? ' checked' : '' ?>><span><?= e(__('Nur dazwischen')) ?></span></label>
          <label><input type="radio" name="gk-restmode" value="none" data-gk-look-f="restmode"<?= $rm === 'none' ? ' checked' : '' ?>><span><?= e(__('Keine')) ?></span></label>
        </div>
        <p class="f-help"><?= e(__('„Nur dazwischen“ zeigt nur graue Flächen, die ringsum von der Auswahl umschlossen sind – Lücken bleiben sichtbar, der Rest fällt weg.')) ?></p>
      </fieldset>

      <fieldset class="gk-fit gk-lines-set"><legend><?= e(__('Linien')) ?></legend>
        <?php $ew = (int) $o['edge']; $lw = (int) $o['lines_w']; $fmtPx = fn(int $n): string => str_replace('.', ',', (string) round($n * 0.2, 1)); ?>
        <div class="gk-range">
          <label for="gk-edge"><?= e(__('Rand der Gebiete')) ?></label>
          <input type="range" id="gk-edge" min="0" max="30" step="1" value="<?= $ew ?>" data-gk-look-f="edge" aria-describedby="gk-edge-h">
          <span class="gk-range__num"><input type="number" min="0" max="6" step="0.2" value="<?= e(str_replace(',', '.', $fmtPx($ew))) ?>" data-gk-num-for="gk-edge" aria-label="<?= e(__('Rand der Gebiete in Pixeln')) ?>"> px</span>
          <p class="f-help" id="gk-edge-h"><?= e(__('Linie um jedes Gebiet (Standard 1,4 px, 0 = ohne Rand).')) ?></p>
        </div>
        <label class="gk-lab-check gk-switch"><input type="checkbox" role="switch" data-gk-look-f="lines"<?= $o['lines'] ? ' checked' : '' ?>> <?= e(__('Grenzen innerhalb der Gebiete zeigen')) ?></label>
        <div class="gk-range" data-gk-lines-w>
          <label for="gk-lw"><?= e(__('Stärke der Grenzen innerhalb')) ?></label>
          <input type="range" id="gk-lw" min="0" max="30" step="1" value="<?= $lw ?>" data-gk-look-f="lines_w" aria-describedby="gk-lw-h">
          <span class="gk-range__num"><input type="number" min="0" max="6" step="0.2" value="<?= e(str_replace(',', '.', $fmtPx($lw))) ?>" data-gk-num-for="gk-lw" aria-label="<?= e(__('Stärke der Grenzen innerhalb in Pixeln')) ?>"> px</span>
          <p class="f-help" id="gk-lw-h"><?= e(__('Feine Linien zwischen den Flächen eines Gebiets (Standard 0,6 px).')) ?></p>
        </div>
      </fieldset>

      <fieldset class="gk-fit"><legend><?= e(__('Namen in der Karte')) ?></legend>
        <?php $nm = !$o['labels'] ? 'none' : (($o['names'] ?? 'always') === 'hover' ? 'hover' : 'always'); ?>
        <div class="gk-seg" role="radiogroup" aria-label="<?= e(__('Namen der Gebiete')) ?>" data-gk-names>
          <label><input type="radio" name="gk-names" value="always" data-gk-look-f="namesmode"<?= $nm === 'always' ? ' checked' : '' ?>><span><?= e(__('Immer')) ?></span></label>
          <label><input type="radio" name="gk-names" value="hover" data-gk-look-f="namesmode"<?= $nm === 'hover' ? ' checked' : '' ?>><span><?= e(__('Beim Überfahren')) ?></span></label>
          <label><input type="radio" name="gk-names" value="none" data-gk-look-f="namesmode"<?= $nm === 'none' ? ' checked' : '' ?>><span><?= e(__('Nie')) ?></span></label>
        </div>
        <p class="f-help"><?= e(__('„Beim Überfahren“ zeigt den Namen eines Gebiets nur, solange die Maus darauf zeigt oder es per Tastatur angesteuert ist; auf Touch-Geräten immer. Hier stehen alle Namen zum Verschieben – das echte Verhalten zeigt der Reiter „Live-Test“.')) ?></p>
        <div class="gk-lab-row">
          <div class="f"><label for="gk-ls"><?= e(__('Schriftgröße')) ?></label>
            <select id="gk-ls" data-gk-look-f="label_size"><?php foreach (Labels::sizeOptions() as $k => $l): ?><option value="<?= e($k) ?>"<?= $k === $o['label_size'] ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
          <div class="f"><label for="gk-lst"><?= e(__('Stil')) ?></label>
            <select id="gk-lst" data-gk-look-f="label_style"><?php foreach (Labels::styleOptions() as $k => $l): ?><option value="<?= e($k) ?>"<?= $k === $o['label_style'] ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
        </div>
        <label class="gk-lab-check"><input type="checkbox" data-gk-look-f="label_caps"<?= $o['label_caps'] ? ' checked' : '' ?>> <?= e(__('Großbuchstaben')) ?></label>
        <label class="gk-lab-check"><input type="checkbox" data-gk-look-f="pill_shadow"<?= $o['pill_shadow'] ? ' checked' : '' ?>> <?= e(__('Schatten unter Pill-Beschriftungen')) ?></label>
        <label class="gk-lab-check gk-switch"><input type="checkbox" role="switch" data-gk-look-f="list"<?= $o['list'] ? ' checked' : '' ?>> <?= e(__('Liste der Gebiete unter der Karte zeigen (sonst nur für Screenreader)')) ?></label>
        <form method="post" action="<?= e(url($adm . '/beschriftung/automatisch')) ?>" class="gk-lab-autoform" data-confirm="<?= e(__('Alle Beschriftungen automatisch neu setzen? Von Hand gesetzte Lagen und Ankerpunkte gehen verloren, eigene Texte und Stile bleiben.')) ?>">
          <?= csrf_field() ?><button class="adm-btn adm-btn--small adm-btn--ghost"><?= icon('crosshair') ?> <?= e(__('Lage aller Namen automatisch neu setzen')) ?></button>
        </form>
      </fieldset>

      <fieldset class="gk-fit gk-lab-panel" data-gk-labpanel><legend><?= e(__('Gewähltes Gebiet')) ?></legend>
        <div class="f"><label for="gk-lab-sel" class="adm-sr"><?= e(__('Gebiet')) ?></label>
          <select id="gk-lab-sel" data-gk-lab-sel><?php foreach ($labelRegions as $r): ?><option value="<?= e($r['key']) ?>"><?= e($r['name']) ?></option><?php endforeach; ?></select></div>
        <div class="f"><label for="gk-lab-show"><?= e(__('Name')) ?></label>
          <select id="gk-lab-show" data-gk-lab-f="show"><option value="" data-gk-inherit><?= e(__('wie alle Gebiete')) ?></option><option value="on"><?= e(__('zeigen')) ?></option><option value="off"><?= e(__('ausblenden')) ?></option></select></div>
        <div class="f"><label for="gk-lab-text"><?= e(__('Text')) ?></label>
          <textarea id="gk-lab-text" rows="2" maxlength="<?= Labels::MAX_TEXT ?>" data-gk-lab-f="text" aria-describedby="gk-lab-text-h"></textarea>
          <p class="f-help" id="gk-lab-text-h"><?= e($labelBound ? __('Steht im Feld „{field}“ des Eintrags. Leer = Name. Neue Zeile mit Enter (höchstens 3).', ['field' => (string) $map['binding']['label']])
              : __('Leer = Name des Gebiets. Für lange Namen einen Kurznamen oder einen Zeilenumbruch (Enter, höchstens 3 Zeilen).')) ?></p></div>
        <div class="gk-lab-row">
          <div class="f"><label for="gk-lab-size"><?= e(__('Schriftgröße')) ?></label>
            <select id="gk-lab-size" data-gk-lab-f="size"><?php foreach (Labels::sizeOptions(true) as $k => $l): ?><option value="<?= e($k) ?>"><?= e($l) ?></option><?php endforeach; ?></select></div>
          <div class="f"><label for="gk-lab-caps"><?= e(__('Großbuchstaben')) ?></label>
            <select id="gk-lab-caps" data-gk-lab-f="caps"><option value=""><?= e(__('wie alle Gebiete')) ?></option><option value="on"><?= e(__('ja')) ?></option><option value="off"><?= e(__('nein')) ?></option></select></div>
        </div>
        <div class="f"><label for="gk-lab-style"><?= e(__('Stil')) ?></label>
          <select id="gk-lab-style" data-gk-lab-f="style"><?php foreach (Labels::styleOptions(true) as $k => $l): ?><option value="<?= e($k) ?>"><?= e($l) ?></option><?php endforeach; ?></select></div>
        <div class="f"><label class="gk-lab-check"><input type="checkbox" data-gk-lab-f="leader"> <?= e(__('Hinweislinie (Text außerhalb, Linie zum Ankerpunkt im Gebiet)')) ?></label>
          <p class="f-help"><?= e(__('Für kleine Gebiete: Text und Ankerpunkt lassen sich getrennt verschieben.')) ?></p></div>
        <div class="gk-lab-pos"><span data-gk-lab-pos></span>
          <button type="button" class="adm-btn adm-btn--small adm-btn--ghost" data-gk-lab-reset><?= icon('arrow-counter-clockwise') ?> <?= e(__('Lage zurücksetzen')) ?></button></div>
        <div class="gk-lab-info" data-gk-lab-info role="status" aria-live="polite"></div>
      </fieldset>

      <fieldset class="gk-fit"><legend><?= e(__('Wirkung')) ?></legend>
        <p class="f-help"><?= __('Alle Farben – Gebiete, einzelne Flächen, automatische Palette – stellen Sie im Reiter <a href="#farben">Farben</a> ein.') ?></p>
        <div class="f"><label for="gk-hover"><?= e(__('Hover- und Fokus-Effekt')) ?></label>
          <select id="gk-hover" data-gk-look-f="hover" aria-describedby="gk-hover-h"><?php foreach (['none' => __('keiner'), 'subtle' => __('dezent – übrige Gebiete abdunkeln'), 'lift' => __('animiert – Gebiet hebt sich hervor')] as $k => $l): ?><option value="<?= e($k) ?>"<?= $k === $o['hover'] ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select>
          <p class="f-help" id="gk-hover-h"><?= e(__('Fahren Sie mit der Maus über ein Gebiet der Karte. Gilt für Maus und Tastatur; bei „Bewegung reduzieren“ zeigt „animiert“ nur einen ruhigen Schatten.')) ?></p>
          <button type="button" class="adm-btn adm-btn--small adm-btn--ghost" data-gk-hover-demo><?= icon('play') ?> <?= e(__('Effekt zeigen')) ?></button></div>
        <label class="gk-lab-check"><input type="checkbox" data-gk-look-f="shadow"<?= $o['shadow'] ? ' checked' : '' ?>> <?= e(__('Schatten unter der Karte')) ?></label>
      </fieldset>
      <div class="gk-lab-save gk-solo-save">
        <button type="button" class="adm-btn adm-btn--primary" data-gk-lab-save disabled><?= e(__('Aussehen speichern')) ?></button>
        <span class="gk-ed__status" data-gk-lab-status role="status" aria-live="polite"></span>
      </div>
    </div>
  </div>
</section>
</div>
<script type="application/json" id="gk-lab-data"><?= json_encode($labelData, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>

<div class="gk-panel" id="test" role="tabpanel" aria-labelledby="gk-tab-test" data-gk-panel="test">
<section class="adm-card gk-test" aria-labelledby="gk-test-h">
  <div class="gk-prev-head">
    <h2 id="gk-test-h"><?= e(__('Live-Test')) ?></h2>
    <div class="gk-seg gk-seg--small" role="group" aria-label="<?= e(__('Breite')) ?>">
      <button type="button" data-gk-tw="full" aria-pressed="true"><?= e(__('Desktop')) ?></button>
      <button type="button" data-gk-tw="768" aria-pressed="false"><?= e(__('Tablet')) ?></button>
      <button type="button" data-gk-tw="390" aria-pressed="false"><?= e(__('Telefon')) ?></button>
    </div>
    <div class="gk-seg gk-seg--small" role="group" aria-label="<?= e(__('Klick auf ein Gebiet')) ?>">
      <button type="button" data-gk-ta="link" aria-pressed="true"><?= e(__('Klick: Link')) ?></button>
      <button type="button" data-gk-ta="info" aria-pressed="false"><?= e(__('Klick: Info-Fenster')) ?></button>
    </div>
    <?= $scheme ?>
  </div>
  <p class="adm-muted"><?= e(__('So verhält sich die Karte auf der Website – mit allen noch nicht gespeicherten Änderungen: Hover, Namen beim Überfahren, Info-Fenster, Tastatur. Links werden hier nur angezeigt, nicht geöffnet. „Klick“ entspricht der Einstellung im Block „Gebietskarte“.')) ?></p>
  <div class="gk-test__stage" data-gk-tstage>
    <div class="gk-prevbox gk-test__box" data-gk-preview data-gk-testbox data-light="<?= e(Preview::vars($kitLight)) ?>" data-dark="<?= e(Preview::vars($kitDark)) ?>" style="<?= e(Preview::vars($kitLight)) ?>"><p class="adm-muted"><?= e(__('Wird geladen …')) ?></p></div>
  </div>
  <p class="gk-test__note" data-gk-tnote role="status" aria-live="polite"></p>
</section>
</div>

<div class="gk-panel" id="einstellungen" role="tabpanel" aria-labelledby="gk-tab-einstellungen" data-gk-panel="einstellungen">
<section class="adm-card">
  <h2><?= e(__('Einstellungen der Karte')) ?></h2>
  <form method="post" action="<?= e(url($adm)) ?>" class="gk-adm-form" data-gk-settings>
    <?= csrf_field() ?>
    <div class="f"><label for="gk-t"><?= e(__('Titel')) ?></label><input id="gk-t" name="m[title]" value="<?= e($map['title']) ?>" maxlength="160" required></div>
    <input type="hidden" name="m[base]" value="<?= e($map['base']) ?>">
    <div class="f"><label for="gk-l"><?= e(__('Ebene')) ?></label>
      <select id="gk-l" name="m[level]"><?php foreach ($base['levels'] as $k => $l): ?><option value="<?= e($k) ?>"<?= $k === $map['level'] ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select>
      <p class="f-help"><?= e(__('Achtung: Nach einem Wechsel der Ebene passen die zugeordneten Flächen nicht mehr.')) ?></p></div>
    <fieldset class="f gk-adm-scope"><legend><?= e($base['partLabel']) ?></legend>
      <p class="f-help"><?= e(__('Keine Auswahl = ganz Deutschland.')) ?></p>
      <div class="gk-adm-checks"><?php foreach ($base['parts'] as $sn => $name): ?><label><input type="checkbox" name="m[scope][]" value="<?= e($sn) ?>"<?= in_array($sn, $map['scope'], true) ? ' checked' : '' ?>> <?= e($name) ?></label><?php endforeach; ?></div>
    </fieldset>
    <p class="f-help gk-adm-moved"><?= icon('info') ?> <?= __('Linien (Rand, Grenzen innerhalb) und die Liste der Gebiete unter der Karte stellen Sie mit Live-Vorschau unter <a href="#darstellung">Aussehen und Namen</a> ein.') ?></p>
    <p class="f-help gk-adm-moved"><?= icon('info') ?> <?= __('Ausschnitt (ganze Karte oder nur die Gebiete) und Flächen ohne Gebiet stellen Sie mit Live-Vorschau unter <a href="#darstellung">Aussehen</a> ein.') ?></p>
    <fieldset class="f"><legend><?= e(__('Quelle der Gebiete')) ?></legend>
      <label><input type="radio" name="m[source]" value="own"<?= $own ? ' checked' : '' ?>> <?= e(__('hier pflegen')) ?></label><br>
      <label><input type="radio" name="m[source]" value="table"<?= !$own ? ' checked' : '' ?>> <?= e(__('aus einer Datentabelle')) ?></label>
    </fieldset>
    <?php if (!$own): $b = $map['binding']; $fo = $table ? Bound::fieldOptions($table) : ['' => '–']; ?>
    <fieldset class="f gk-adm-bind"><legend><?= e(__('Datentabelle')) ?></legend>
      <div class="f"><label for="gk-bt"><?= e(__('Tabelle')) ?></label><select id="gk-bt" name="m[binding][table]"><?php foreach ($tables as $h => $n): ?><option value="<?= e((string) $h) ?>"<?= (string) $h === $b['table'] ? ' selected' : '' ?>><?= e($n) ?></option><?php endforeach; ?></select>
        <p class="f-help"><?= e(__('Nach dem Wechsel der Tabelle speichern – dann erscheinen ihre Felder.')) ?></p></div>
      <?php if ($table): foreach (['units' => __('Feld mit den Flächen (Pflicht)'), 'name' => __('Name (leer = Titel des Eintrags)'), 'color' => __('Farbe (Feld vom Typ Farbe)'),
          'color_dark' => __('Farbe im Dunkeln (optional, sonst automatisch)'),
          'link' => __('Link (leer = Detailseite des Eintrags)'), 'text' => __('Infotext'), 'image' => __('Bild'), 'contact' => __('Kontakt'),
          'site' => __('Website (Schlüssel oder Adresse – für „Gebiet dieser Website“)'),
          'label' => __('Beschriftung in der Karte (Kurzname, optional – Text oder Textfeld)')] as $k => $label): ?>
      <div class="f"><label for="gk-b<?= e($k) ?>"><?= e($label) ?></label><select id="gk-b<?= e($k) ?>" name="m[binding][<?= e($k) ?>]"><?php foreach ($fo as $fn => $fl): ?><option value="<?= e((string) $fn) ?>"<?= (string) $fn === ($b[$k] ?? '') ? ' selected' : '' ?>><?= e($fl) ?></option><?php endforeach; ?></select></div>
      <?php endforeach; endif; ?>
    </fieldset>
    <?php endif; ?>
    <div class="adm-savebar gk-solo-save"><button class="adm-btn adm-btn--primary"><?= e(__('Einstellungen speichern')) ?></button></div>
  </form>
  <form method="post" action="<?= e(url($adm . '/loeschen')) ?>" data-confirm="<?= e(__('Karte „{title}“ mit allen Gebieten löschen? Blöcke mit dieser Karte bleiben leer.', ['title' => $map['title']])) ?>">
    <?= csrf_field() ?><button class="adm-btn adm-btn--small adm-btn--danger"><?= e(__('Karte löschen')) ?></button>
  </form>
</section>
</div>

<div class="gk-bar" data-gk-bar hidden role="region" aria-label="<?= e(__('Änderungen')) ?>">
  <span class="gk-bar__msg" data-gk-bar-msg role="status" aria-live="polite"></span>
  <button type="button" class="adm-btn adm-btn--ghost" data-gk-bar-discard><?= e(__('Verwerfen')) ?></button>
  <button type="button" class="adm-btn adm-btn--primary" data-gk-bar-save><?= e(__('Speichern')) ?></button>
</div>
<script type="application/json" id="gk-bar-data"><?= json_encode(['t' => ['changes' => __('Nicht gespeichert: {list}'), 'saving' => __('Wird gespeichert …'), 'saved' => __('Alles gespeichert.'),
    'discard' => __('Alle nicht gespeicherten Änderungen verwerfen?'), 'gebiete' => __('Zuordnung'), 'farben' => __('Farben und Namen der Gebiete'), 'grundkarte' => __('Grundkarte und Linien'), 'darstellung' => __('Aussehen und Namen'),
    'einstellungen' => __('Einstellungen'), 'failed' => __('Nicht alles gespeichert – bitte Hinweise prüfen.')]], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
