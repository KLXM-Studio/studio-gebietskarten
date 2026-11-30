<?php /** Entwicklerhandbuch · Gebietskarten (Erweiterung „gebietskarten“, Paket klxm/studio-gebietskarten) – Extension::docs('technical'), nach „Medien“ */ ?>
  <p class="lead">Gebietskarten ist ein eigenes Paket (<code>klxm/studio-gebietskarten</code>, Composer-Typ <code>klxm-studio-extension</code>, Namensraum
    <code>Klxm\Gebietskarten</code>, MIT). Es fasst Flächen einer Kartengrundlage zu Gebieten zusammen und gibt sie als serverseitig gerendertes SVG aus –
    ohne Kartenbibliothek, ohne Kacheln, ohne Anfragen an Dritte. Abgegrenzt von <code>Core\Maps</code> (Straßenkarten mit MapLibre).</p>

  <h3 id="gebietskarten-aufbau">Aufbau und Andockstellen</h3>
  <ul>
    <li><b>Dateien:</b> <code>extension.php</code> (Manifest), <code>src/</code> – <code>Topo</code> (TopoJSON lesen, verschmelzen, projizieren,
      vereinfachen, SVG-Pfade), <code>Bases</code> (Grundlagen, Ebenen, Quellenvermerk), <code>DataPacks</code> (Nachladen), <code>Repo</code>
      (Tabellen), <code>Bound</code> (Datentabellen), <code>EntryAssign</code> (Zuordnung per Klick in Einträge), <code>Render</code> (Ausgabe),
      <code>Colors</code> (Farben, Dunkel-Werte), <code>Labels</code> (Beschriftungen), <code>Preview</code> (Kit-Farben wie auf der Website), <code>AdminController</code>,
      <code>SelfTest</code>; <code>blocks/gebietskarte.php</code>, <code>views/admin/</code>, <code>data/de/</code> (Länder, Kreise),
      <code>assets/</code> (Quellen) und <code>public/</code> (gebaut, <code>extensions:publish</code>).</li>
    <li><b>Integrationspunkte:</b> <code>feature()</code> + <code>permissions()</code> (<code>gebietskarten.edit</code>), <code>table()</code>
      (<code>gebietskarten_maps</code>, <code>gebietskarten_regions</code>), <code>blocks()</code> (Typ <code>gebietskarte</code>), <code>adminPage()</code>
      (Art <code>content</code>), <code>adminAssets()</code> (Editor-Skript und Skript der Website – Hover in der Vorschau – nur auf der Bearbeiten-Seite), <code>routes()</code> (alle unter
      <code>/admin/gebietskarten</code> mit Recht, CSRF über den Router), <code>health()</code>, <code>backupSkip()</code> (nachladbare Daten und Zwischenspeicher),
      <code>docs()</code>, <code>command()</code>.</li>
    <li><b>Befehle:</b> <code>gebietskarten:daten [--land=05,06] [--from=URL|Ordner] [--list] [--remove]</code>, <code>gebietskarten:selftest</code>.</li>
  </ul>

  <h3 id="gebietskarten-geometrie">Geometrie: lückenlos verschmelzen</h3>
  <p>Die Kartendaten sind TopoJSON: Jede Grenze zwischen zwei Flächen ist genau ein <i>Bogen</i>, beide Nachbarn verweisen darauf.
    <code>Topo::merge($einheiten, $boegen)</code> zählt die Bögen eines Gebiets – Bögen, die zweimal vorkommen, liegen innen und fallen weg; der Rest wird an den
    Endpunkten zu Ringen verkettet (wie <code>topojson.merge</code>). Vereinfacht wird nach dem Projizieren je Bogen (Douglas-Peucker, Endpunkte fest,
    ca. 0,5 px), damit Nachbarn dieselbe Grenze behalten. Die Gemeinden aller Länder stammen aus <b>einer</b> Topologie und tragen in <code>arcIds</code>
    die Nummern der Gesamt-Topologie – Gebiete über Landesgrenzen hinweg verschmelzen ebenso. Projektion: abstandstreue Zylinderprojektion mit
    cos(mittlere Breite), Breite 1000 Einheiten. Ergebnis je Karte und Zuordnung in <code>storage/cache/gebietskarten/</code>.</p>

  <h3 id="gebietskarten-ausgabe">Ausgabe (CSP, Zugänglichkeit, Farben)</h3>
  <pre><code>use Klxm\Gebietskarten\{Repo, Render};
echo Render::html(Repo::map(3), ['mode' => 'current', 'action' => 'info']);   // mode: overview|highlight|current|site, action: link|info|none
$svg = Render::svg(Repo::map(3));                                               // eigenständiges SVG (feste Farben, Quellenvermerk)</code></pre>
  <ul>
    <li><code>&lt;figure class="gk"&gt;</code> mit <code>&lt;svg role="group" aria-labelledby&gt;</code> und <code>&lt;title&gt;</code>; Gebiete mit Link als
      <code>&lt;a class="gk-area" aria-label&gt;</code>, beim Info-Fenster mit Sprungziel <code>#…-r{id}</code> in der Liste (ohne JavaScript nutzbar), sonst
      <code>&lt;g&gt;</code>. Darunter <code>&lt;ul class="gk-list"&gt;</code> (sichtbar oder <code>gk-sr</code>) und <code>&lt;p class="gk-src"&gt;</code> mit dem Quellenvermerk.</li>
    <li>Keine <code>style</code>-Attribute: Farben als Klassen <code>gk-c-accent|accent-soft|accent-deep|surface|muted|p1…p12</code> (Variable <code>--gk-c</code>),
      eigene Farben hell als SVG-Darstellungsattribut <code>fill</code> plus Klasse <code>gk-c-own gk-x-{hell}-{dunkel}</code>. Alle Farben aus dem Kit-Vertrag (<code>--kit-*</code>) mit Rückfall; eigene
      Variablen <code>--gk-bg, --gk-ink, --gk-muted, --gk-edge, --gk-rest, --gk-focus, --gk-dim</code> – Kits steuern über sie nach.</li>
    <li>Grundkarte und Linien (seit 0.11.0): Optionen <code>rest_c</code>, <code>edge_c</code>, <code>lines_c</code> (leer = automatisch, Kitfarbe aus
      <code>Colors::BASE</code> oder #rrggbb) und <code>…_d</code> (im Dunkeln). Gewählte Werte setzt die erzeugte Datei <code>farben-….css</code> an
      <code>.gk</code> (<code>--gk-rest</code>, <code>--gk-edge</code>, <code>--gk-line</code>).</li>
    <li><b>Automatische Farben</b> (seit 0.2.1): <code>Colors::assign($regions, $geo['neighbors'])</code> – Palette <code>Colors::AUTO</code> ohne Grau
      (<code>p8</code> nur von Hand), Nachbarn aus gemeinsamen Bögen der Topologie (<code>Render::neighbors()</code>, im Zwischenspeicher der Geometrie)
      bekommen verschiedene Farben (gierige Graphfärbung: Position, dann seltenste freie Farbe); ohne Konflikt gilt weiter Position 1 → <code>p1</code>.
      Hell mischt das CSS mit <code>--kit-bg</code> (Anteil <code>Colors::MIX</code>, sonst 78 %), im Dunkeln setzt die erzeugte Datei
      <code>farben-….css</code> je benutzter Palettenfarbe <code>--gk-c</code> auf <code>Colors::paletteDark()</code> (Beschriftung ≥ 4,5:1).</li>
    <li><b>Eigene Farben im Dunkeln</b> (Spalte <code>color_dark</code>, Bindung <code>color_dark</code>): Wert aus dem Feld oder <code>Colors::dark()</code> –
      78 % mit dem Dunkel-Hintergrund gemischt, dann mit <code>Core\Design::readable()</code> Richtung Hintergrund, bis die Schriftfarbe im Dunkeln
      (<code>--kit-ink</code>) darauf 4,5:1 erreicht. Die Dunkel-Regel steht in einer erzeugten Datei im Medienordner der Website
      (<code>media/gebietskarten/farben-{prüfsumme}.css</code>, wie die Design-Datei des Cores; <code>style-src 'self'</code>) unter der Dunkel-Regel des Kits
      (<code>design.dark</code>: <code>media</code> + <code>scope</code>, Schalter-Klasse <code>manual.dark</code>, <code>force</code>) – ohne Dunkel-Angabe des Kits bleiben
      eigene Farben hell. Ältere Dateien werden nach sieben Tagen entfernt. In der Vorschau der Verwaltung trägt jede Fläche <code>--gk-d</code> inline.</li>
    <li>Stylesheet <code>css/gebietskarten.css</code> einmal je Seite; Skript <code>js/gebietskarten.js</code> (unter 4 KB) nur beim Info-Fenster oder beim
      Hover-Effekt „animiert“. Position des Fensters per CSSOM.</li>
  </ul>

  <h3 id="gebietskarten-darstellung-tech">Darstellung (seit 0.4.0)</h3>
  <p>Optionen der Karte (<code>options</code>, <code>Repo::LOOK</code>), gepflegt im Abschnitt „Darstellung“ des Editors über
    <code>POST /admin/gebietskarten/{id}/darstellung</code> (JSON <code>{options, draft}</code>; <code>draft</code> zeichnet nur die Vorschau,
    <code>Repo::look()</code> bereinigt, <code>Repo::saveLook()</code> speichert). Das Formular „Einstellungen“ lässt diese Werte unverändert.
    Standard = bisheriges Aussehen; Bestandskarten bekommen keine zusätzliche Klasse, kein Attribut und kein Skript (Ausgabe Zeichen für Zeichen gleich).</p>
  <table class="doc-table">
    <tr><th>Option</th><th>Werte</th><th>Ausgabe</th></tr>
    <tr><td><code>hover</code></td><td><code>none|subtle|lift</code></td><td><code>gk--hover-subtle</code>: nur CSS (<code>.gk-areas:has(&gt; .gk-area:hover)</code>, Maus nur bei
      <code>@media (hover: hover)</code>, <code>:focus-visible</code> immer) dunkelt die übrigen Gebiete auf <code>--gk-dim</code> ab.
      <code>gk--hover-lift</code>: jedes Gebiet mit <code>data-gk-k</code> und <code>data-gk-pole="x y"</code> (Pol der Unzugänglichkeit), jede Beschriftung in einer
      Hülle <code>&lt;g class="gk-lk" data-gk-k&gt;</code>; Skript siehe unten.</td></tr>
    <tr><td><code>shadow</code></td><td>bool</td><td><code>gk--shadow</code>: <code>filter: drop-shadow(var(--gk-shadow))</code> am SVG.</td></tr>
    <tr><td><code>pill_shadow</code></td><td>bool</td><td><code>gk--pillshadow</code>: <code>drop-shadow(var(--gk-pill-shadow))</code> am Rechteck der Pills, beim Anheben
      <code>--gk-pill-shadow-up</code>.</td></tr>
    <tr><td><code>palette</code></td><td><code>default|accent</code></td><td>automatische Farben: Palette oder Töne der Akzentfarbe (<code>Colors::assign($regions, $neighbors, $preset)</code>).</td></tr>
    <tr><td><code>label_style</code></td><td>+ <code>pill-light|pill-dark</code></td><td>auch je Gebiet (<code>labels.r{id}.style</code>).</td></tr>
  </table>
  <ul>
    <li><b>Hover „animiert“</b> (<code>js/gebietskarten.js</code>, Ereignisse am Dokument – gilt auch für nachgeladene Vorschauen): bei <code>pointerover</code>
      (nicht <code>pointerType</code> touch) bzw. <code>focusin</code> mit <code>:focus-visible</code> eine Ebene <code>&lt;g class="gk-lift" aria-hidden="true"&gt;</code>
      vor <code>.gk-labels</code> (also über Flächen und Linien, unter den Beschriftungen) mit einer Kopie des Pfads (Klassen des Gebiets, <code>gk-area</code> →
      <code>gk-liftarea</code>) und den Linien der Karte, beschnitten per <code>clipPath</code> auf das Gebiet. <code>transform-origin</code> am Pol per CSSOM
      (keine <code>style</code>-Attribute im HTML, CSP <code>style-src 'self'</code>), Klasse <code>is-up</code> → <code>scale(var(--gk-lift))</code> mit
      <code>cubic-bezier(.34, 1.56, .64, 1)</code> und <code>drop-shadow(var(--gk-lift-shadow))</code>; dieselbe Klasse an der Beschriftung. Tastaturfokus:
      <code>is-focus</code> zeichnet den Fokusrand an der Kopie. <code>prefers-reduced-motion: reduce</code>: kein <code>transform</code>, keine Übergänge – nur der Schatten.</li>
    <li><b>Pill</b> (<code>Labels::isPill()</code>): <code>&lt;g class="gk-pill gk-pill-l|d"&gt;&lt;rect class="gk-pill__bg" rx&gt;&lt;text&gt;</code>. Maße
      <code>Labels::pillBox()</code> = <code>box()</code> + <code>PILL_PAD</code> (0,55 / 0,32 em), auch für Platzprüfung, Größe „automatisch“ und Hinweislinie;
      <code>rx</code> = Höhe/2, mehrzeilig 0,6 em. Farben: <code>--gk-pill-bg</code> (<code>--kit-surface</code>), <code>--gk-pill-ink</code>, <code>--gk-pill-line</code>,
      <code>--gk-pill-dark-bg</code> (<code>color-mix(in srgb, --kit-accent 45 %, #000)</code> = <code>Labels::pillDark()</code>), <code>--gk-pill-dark-ink</code>.
      Kontrast in <code>Labels::tone()</code> (Töne <code>pl</code>/<code>pd</code>). Telefon: die Gruppe skaliert um ihre Mitte
      (<code>transform-box: fill-box</code>, Klasse <code>gk-pz-{größe}{telefon}</code> = Verhältnis der Schriftgrößen), statt die Schrift zu vergrößern – so passt das Rechteck.
      Das Rechteck nimmt keine Zeigerereignisse an (Klicks gehen an das Gebiet).</li>
    <li><b>Töne der Akzentfarbe:</b> <code>Colors::TONES</code> (<code>a1</code>–<code>a3</code> mit <code>--kit-bg</code>, <code>a4</code>–<code>a6</code> mit
      <code>--kit-ink</code> gemischt, sRGB), Reihenfolge <code>TONE_ORDER</code> (hell und kräftig im Wechsel), Nachbarn wie bei der Palette verschieden. Ausgabe als Klasse
      <code>gk-c-aN</code> – das CSS mischt mit den Kit-Farben, im Dunkeln von selbst passend. Erreicht ein Ton (nach <code>Preview::kit()</code>) weder mit
      <code>Labels::DARK</code> noch mit <code>LIGHT</code> 4,5:1, verschiebt <code>Colors::tone()</code> ihn leicht dunkler bzw. heller; <code>Render::paints()</code> gibt ihn
      dann als feste Farbe aus (wie eine eigene Farbe, Dunkel-Wert in <code>farben-….css</code>).</li>
    <li><b>Dunkel:</b> Schatten im Dunkeln kräftiger – <code>Colors::DARK_SHADOWS</code> in der erzeugten Datei unter der Dunkel-Regel des Kits
      (<code>Colors::sheet(…, $shadows)</code>), in der Vorschau „Dunkel“ der Verwaltung dieselben Werte per CSS.</li>
    <li><b>Kits</b> steuern nur Standardwerte über Variablen: <code>--gk-shadow</code>, <code>--gk-lift</code> (1,05), <code>--gk-lift-shadow</code>, <code>--gk-pill-*</code>,
      <code>--gk-dim</code>; die Auswahl trifft die Redaktion je Karte.</li>
  </ul>

  <h3 id="gebietskarten-labels">Beschriftungen (<code>Labels</code>, seit 0.3.0)</h3>
  <ul>
    <li><b>Daten:</b> Spalte <code>gebietskarten_maps.labels</code> (JSON) je Gebiet (<code>r{id}</code> bzw. <code>e{eintrag}</code>, auch bei Datentabellen –
      „Kartenmetadaten“): <code>show</code> (<code>on|off</code>, sonst Karte), <code>text</code> (bis 3 Zeilen, 120 Zeichen), <code>pos</code>/<code>anchor</code>
      (<code>[Länge, Breite]</code> – unabhängig vom Ausschnitt), <code>leader</code>, <code>size</code> (<code>auto|s|m|l</code>), <code>style</code>
      (<code>auto|kit|dark|light|tag|pill-light|pill-dark</code>), <code>caps</code>. <code>Labels::clean()</code>/<code>cleanAll()</code> behalten nur gültige, abweichende Werte.
      Karte (<code>options</code>): <code>labels</code>, <code>label_size</code>, <code>label_style</code>, <code>label_caps</code>, <code>label_mode</code>.
      Text aus der Datentabelle: Bindung <code>label</code> (Feld Text/Textfeld) → <code>$region['label_field']</code>; Schreiben über
      <code>Labels::saveEntryTexts()</code> mit <code>Entries::save()</code> und <code>EntryEdit::reason()</code> wie die Zuordnung per Klick.</li>
    <li><b>Lage:</b> <code>Labels::pole()</code> – Pol der Unzugänglichkeit (polylabel: Raster mit Prioritätswarteschlange, gerade/ungerade über alle Ringe,
      Genauigkeit 1/80 der kleineren Seite) auf den projizierten, vereinfachten Ringen; zwischengespeichert in <code>Render::geometry()['poles']</code>
      (<code>[x, y, Abstand]</code>), dazu <code>['proj']</code> = <code>[minLon, maxLat, kx, s, ox, pad]</code> für <code>Labels::toSvg()/toGeo()</code>.
      <b>Bestandskarten</b>: <code>Repo::decodeMap()</code> setzt bei Optionen ohne <code>label_mode</code> <code>Repo::LEGACY</code> (bisheriger Punkt
      <code>geometry()['labels']</code>, Größe M, Stil <code>kit</code>) – die Ausgabe ist dann Zeichen für Zeichen wie vor 0.3.0. <code>POST …/beschriftung/automatisch</code>
      setzt <code>label_mode = pole</code> und entfernt <code>pos</code>/<code>anchor</code> (<code>Labels::resetPositions()</code>).</li>
    <li><b>Größe und Platz:</b> Textmaße geschätzt (<code>Labels::box()</code>: Zeichen × Schriftgröße × 0,54, Großbuchstaben 0,66; Zeilenhöhe 1,15) –
      die Website misst nichts im Browser. <code>Labels::boxInside()</code> prüft das Rechteck gegen den Pfad des Gebiets (Mitte innen, keine Kante
      schneidet, Liang-Barsky). <code>auto</code> = größte von L/M/S (23/18/14 Einheiten bei 1000 Breite), die passt.</li>
    <li><b>Stil und Kontrast:</b> <code>Labels::tone()</code> vergleicht <code>Labels::DARK</code> (#16191d) und <code>LIGHT</code> (#fff) mit der Gebietsfarbe
      (<code>Colors::approx()</code> hell, <code>approxDark()</code> dunkel; Hinweislinie: Hintergrund des Kits) und nimmt den besseren Kontrast. Klassen
      <code>gk-tone-d|l</code> (hell), <code>gk-tdk-d|l</code> (dunkel: Regel in der erzeugten Datei <code>farben-….css</code> unter der Dunkel-Regel des Kits,
      <code>Colors::sheet(…, $labelTones)</code>), <code>gk-tag</code> (Etikett: SVG-Filter mit <code>feFlood class="gk-tagbg"</code>, Farbe per CSS),
      <code>gk-ls-s|l</code>, <code>gk-lc</code>. Variablen <code>--gk-lab-dark</code>, <code>--gk-lab-light</code>. Mehrzeilig: <code>&lt;tspan x dy="…em"&gt;</code>.</li>
    <li><b>Telefon-Regel</b> (nur <code>label_mode = pole</code>, Klasse <code>gk--lab2</code>): <code>.gk-map</code> ist Container (<code>gk-map</code>); unter
      36rem Schrift 22/29/37 Einheiten (×1,6). <code>layout()</code> prüft die Telefon-Größe und nimmt sonst die nächstkleinere (<code>gk-lp-m|s</code>);
      passt keine bzw. bei Hinweislinien: <code>gk-lh</code> (<code>display: none</code>).</li>
    <li><b>Ausgabe:</b> <code>Labels::layout($map, $regions, $geo, $effs, $all, $contrast)</code> → <code>Labels::svg()</code> (Website:
      <code>&lt;g class="gk-labels" aria-hidden="true"&gt;</code>, die Namen tragen die Links bzw. <code>&lt;title&gt;</code> der Gebiete) bzw.
      <code>Labels::export()</code> (SVG-Export, feste Farben, Etikett als Rechteck). Keine <code>style</code>-Attribute, keine Skripte.</li>
    <li><b>Editor:</b> <code>Render::html($map, ['labelEdit' =&gt; true])</code> – alle Beschriftungen (auch ausgeblendete) als Gruppe
      <code>[data-gk-lab]</code> mit fokussierbarem Kasten (<code>role="button"</code>, <code>aria-label</code> mit dem sichtbaren Text), Ankerpunkte als eigene Griffe
      (<code>[data-gk-anchor]</code>), <code>data-gk-proj</code> am SVG. Das Skript rechnet Zeigerposition → Länge/Breite und schickt Entwürfe an
      <code>POST /admin/gebietskarten/{id}/beschriftung</code> (JSON <code>{labels, texts, draft}</code>; Antwort <code>box</code>, <code>info</code> je Gebiet mit
      Größe, Ton, Kontrast <code>cL</code>/<code>cD</code>, <code>fits</code>, <code>fitsPhone</code>; ohne <code>draft</code> gespeichert plus <code>preview</code>).</li>
  </ul>

  <h3 id="gebietskarten-kitfarben">Kit-Farben in der Verwaltung (<code>Preview::kit()</code>)</h3>
  <p>Die Verwaltung lädt das Kit nicht. <code>Preview::kit($dark)</code> löst die Werte deshalb wie der Browser der Website auf: Stylesheet des Kits
    (<code>public/assets/kits/{kit}/css/site.css</code>, Eltern-Kits zuerst) – Variablen an <code>:root</code>, <code>html</code>, <code>body</code>, <code>*</code>,
    <code>:where(*)</code> außerhalb von <code>@media</code>, im Dunkeln zusätzlich unter den Dunkel-Selektoren des Kits –, darüber <code>Core\Design::css()</code>
    (Werte der Website samt Ableitungen), dann <code>var()</code>, <code>color-mix()</code> (sRGB-Näherung), <code>light-dark()</code>, <code>#rgb</code>, <code>rgb()</code>.
    Ergebnis: <code>accent, bg, ink, text, muted, surface, line</code> plus <code>source</code> (<code>kit</code> | <code>tokens</code>). Kits ohne
    Kit-Vertrag: Design-Tokens nach üblichen Namen. Genutzt für die Vorschau, die Editor-Karte, den Dunkel-Wert eigener Farben und den SVG-Export.</p>

  <h3 id="gebietskarten-daten-tech">Kartendaten und Nachladen</h3>
  <ul>
    <li><b>Quelle:</b> BKG VG250 (Ebenen, Stand 01.01.), Datenlizenz Deutschland – Namensnennung 2.0. Aufbereitet mit <code>tools/kartendaten/build.mjs</code>
      (mapshaper, nur für die Pflege, <code>export-ignore</code>): nur Landflächen (GF 4), im Quellsystem topologieerhaltend vereinfacht (Länder 1500 m,
      Kreise 600 m, Gemeinden 120 m), WGS84, quantisiert (1e5). Merkmale: <code>id</code> (AGS), <code>ars</code>, <code>name</code>, <code>bez</code>,
      <code>l</code> (Land), <code>k</code> (Kreis), <code>x</code>/<code>y</code> (Punkt im Inneren für Beschriftungen).</li>
    <li><b>Im Paket:</b> <code>data/de/laender.topo.json</code>, <code>data/de/kreise.topo.json</code>. <b>Nachladen:</b> Gemeinden je Land aus dem Branch
      <code>data</code> des Repositorys (<code>DataPacks::SOURCE</code>, <code>manifest.json</code> mit SHA-256) nach <code>storage/gebietskarten/de/gemeinden/</code>
      (für alle Websites). Eigene Quelle: <code>'gebietskarten' =&gt; ['data_url' =&gt; …]</code> in der Konfiguration (Adresse oder lokaler Ordner).
      Abruf über <code>Core\Http\Fetch</code> (SSRF-Schutz, Größenlimit), jede Datei wird geprüft (Prüfsumme, Topologie, nur Gemeinden des Landes).</li>
    <li><b>Weitere Grundlagen</b> (Welt, andere Länder) kommen in <code>Bases::all()</code> dazu – mit eigener Quelle, Lizenz und eigenem Vermerk.</li>
  </ul>

  <h3 id="gebietskarten-editor">Editor (seit 0.10.0)</h3>
  <p><code>views/admin/edit.php</code> mit Reitern (<code>#gebiete</code>, <code>#beschriftung</code>, <code>#darstellung</code>,
    <code>#einstellungen</code>; alte Anker <code>#gk-…</code> führen zum passenden Reiter) und einer gemeinsamen Speicherleiste
    (<code>assets/js/gebietskarten-admin.js</code>: Teile melden sich mit <code>bar.add(name, {save})</code> an und mit
    <code>bar.dirty(name, bool)</code> als geändert; Einstellungen als Formular zuletzt). Ohne JavaScript stehen alle Abschnitte mit
    eigenen Knöpfen untereinander. Zuordnen: Farbtöpfe (<code>radiogroup</code>), Klick und Malen über Pointer-Ereignisse, Pipette
    (Umschalt), Freigeben (Alt), Verlauf je Geste. Datentabellen: <code>Bound::regionsOf($map, true)</code> liefert im Editor auch
    Entwürfe; <code>POST …/eintrag</code> legt einen Eintrag als Entwurf an (<code>Entries::save</code>),
    <code>POST …/eintrag/{id}/veroeffentlichen</code> veröffentlicht ihn (<code>Entries::setStatus</code>, Recht „Veröffentlichen“).</p>

  <h3 id="gebietskarten-mcp">MCP-Werkzeuge (<code>Mcp</code>, seit 0.9.0)</h3>
  <p>Über <code>Extension::mcpTool</code>: <code>list_area_maps</code>, <code>get_area_map</code>, <code>find_area_units</code> (Namen genau
    auflösen – mehrdeutige mit Kandidaten samt Kreis – oder Teilwortsuche), <code>create_area_map</code>, <code>save_area_region</code>
    (eigene Karten), <code>assign_area_units</code> (<code>mode</code> add | set | remove; Flächen wechseln das Gebiet) und
    <code>delete_area_region</code>; seit 0.10.1 <code>set_area_colors</code> (Farben der Gebiete, einzelner Flächen, Palette – wie Reiter
    „Farben“) und <code>set_area_look</code> (Ausschnitt, Flächen ohne Gebiet, Namen, Linien, Hover, Schatten, Liste, Stil der Namen);
    <code>get_area_map</code> liefert Farben, eingefärbte Flächen und das Aussehen mit. Eigene Karten schreiben über <code>Repo::saveRegion</code>/<code>saveAssignment</code>, Karten aus
    einer Tabelle über <code>EntryAssign::save($map, $byEntry, $drafts)</code> – Rechte, Versionen und Protokoll des Cores, auch für
    Entwürfe, die (noch) kein Gebiet sind. Recht <code>gebietskarten.edit</code>; der Kern führt die Werkzeuge im Namen des Token-Kontos aus.</p>

  <h3 id="gebietskarten-bindung">Datentabellen und Netzwerk</h3>
  <p>Karten mit Quelle <code>table</code> bilden je veröffentlichtem Eintrag ein Gebiet (<code>Bound::regionsOf()</code>). Bindung
    (<code>binding</code>, JSON): <code>table</code>, <code>units</code> (Pflicht), <code>name</code>, <code>color</code>, <code>color_dark</code>, <code>link</code>, <code>text</code>,
    <code>image</code>, <code>contact</code>, <code>site</code>, <code>label</code> (seit 0.3.0, Text der Beschriftung). <code>Bound::resolve()</code> nimmt Schlüssel (auch ohne führende Null) und Namen
    (ohne Groß-/Kleinschreibung, „Kreis …“, Zusätze nach Komma). Geteilte Tabellen (<code>Core\Data\Shared</code>) gehen über <code>Entries</code> wie lokale;
    <code>site</code> vergleicht mit dem Schlüssel und den Hosts der Website.</p>
  <p><b>Postleitzahlen</b> (seit 0.8.0): <code>Nearby::byPlz($plz)</code> liest <code>data/de/plz.json</code> – je PLZ die Kreise (AGS, 5 Stellen) mit Orten
    und Punkt (Mittel der Orte im Kreis), meiste Orte zuerst. Quelle GeoNames Postal Codes DE (CC BY 4.0), erzeugt mit
    <code>node tools/kartendaten/plz.mjs DE.txt</code> (nicht im Paket). Eine Eingabe, die mit fünf Ziffern beginnt, löst <code>Nearby::resolve()</code>
    vor allen anderen Wegen darüber auf: <code>regions</code>/<code>sites</code> aus <code>regionsFor()</code> aller Kreise der PLZ, Punkt und Beschriftung „PLZ Ort“.</p>
  <p><b>„In deiner Nähe“</b> (seit 0.5.0, <code>Nearby</code>): Filter <code>data.nearby</code> des Cores (<code>Core\Data\Nearby::locate()</code>). Fläche über
    <code>Nearby::byName()</code> (Gemeinden, falls nachgeladen, dann Kreise, Länder; Namen wie bei <code>Bound::resolve()</code>, auch AGS) bzw.
    <code>Nearby::byPoint()</code> (Punkt-in-Fläche über die Bögen, gerade/ungerade); Kartenpunkt = Beschriftungspunkt (<code>x</code>/<code>y</code>) der Fläche.
    <code>Nearby::regionsFor($ags)</code>: alle Gebiete von Karten mit Quelle <code>table</code>, deren aufgelöste Flächen die gefundene enthalten oder in ihr liegen
    (Präfix des AGS: Gemeinde 05170048 → Kreis 05170 → Land 05) – Rückgabe <code>regions</code> „{tabelle}:{id}“ und <code>sites</code> (Feld „Website“ als Schlüssel
    oder Host, <code>Nearby::siteKey()</code>). Der Core ordnet damit zuständige Einträge vor die im Umkreis (Verknüpfung oder Funktion mit Verknüpfung auf das Gebiet).
    Seit 0.6.0 zusätzlich Filter <code>data.nearby_point</code>: <code>Nearby::pointOf($tabelle, $id)</code> liefert für Gebiete aus Datentabellen die Mitte
    (Mittel der Beschriftungspunkte ihrer Flächen) – Einträge ohne Kartenfeld kommen so in den Umkreis. Gemeindenamen brauchen die Gemeindedaten der
    Länder (Hinweis mit Knopf im Editor, <code>gebietskarten:data gemeinden --land=05</code>).</p>
  <p><b>Zuordnung per Klick</b> (<code>EntryAssign</code>, Route <code>POST /admin/gebietskarten/{id}/zuordnung</code> wie bei eigenen Karten, JSON
    <code>{"regions": {"{eintrag}": ["05170", …]}}</code>): nur mit <code>can('data.edit', $tabelle)</code> und einem Feld vom Typ <code>multiselect</code>,
    <code>text</code> oder <code>textarea</code>; je Eintrag <code>Core\Data\EntryEdit::reason()</code> (veröffentlicht nur mit <code>data.publish</code>, fremde
    Einträge geteilter Tabellen und externe Quellen nie). Gespeichert wird nur, was sich geändert hat, mit <code>Entries::save($t, $id, [$feld =&gt; …, 'status' =&gt;
    bisher], $notiz)</code> – Prüfung, Bearbeitungssperre, Version (<code>Revisions</code>), <code>EntrySaved</code> (Aktionsprotokoll), Seiten-Cache wie im Core.
    <code>EntryAssign::value()</code> behält Werte außerhalb der Karte, schreibt neue Flächen in der Schreibweise der Tabelle (Mehrheit: Namen oder Schlüssel;
    mehrdeutige Namen als Schlüssel; Mehrfachauswahl nur über vorhandene Optionen) und trennt wie bisher (Zeile, Semikolon, Komma). Antwort: <code>saved</code>,
    <code>errors</code> (je Eintrag), <code>owner</code> (neue Zuordnung), <code>preview</code>.</p>
  <p><b>Reihenfolge</b> eigener Gebiete: <code>POST /admin/gebietskarten/{id}/reihenfolge</code> mit <code>ids[]</code> (Formular oder JSON); JSON-Antwort mit
    <code>order</code>, <code>colors</code> (Palette nach Position) und <code>preview</code>. Editor: HTML-Drag-and-Drop, Knöpfe, <kbd>Alt</kbd>+<kbd>↑/↓</kbd>,
    Ansage über eine Live-Region. Karten aus Datentabellen folgen der Sortierung der Tabelle.</p>
  <p><b>Quellenvermerk</b> an einer Stelle: <code>Bases::attribution()</code> (Anbieter, Jahr, Lizenz, Adressen, Veränderungshinweis) →
    <code>Render::attributionHtml()</code> (unter jeder Karte, Vorschau, Kartendaten) und <code>Render::attributionText()</code> (Mediathek, <code>&lt;desc&gt;</code>
    und zweizeiliger Text im SVG-Export – Links überstehen die SVG-Bereinigung nicht, darum mit Adressen).</p>
  <p>Selbsttest: <code>php bin/console gebietskarten:selftest --site=…</code> (Verschmelzen am Beispiel und an echten Kreisen, über die Landesgrenze,
    Zuordnung, Datentabelle, Ausgabe ohne <code>style</code> und Inline-Skript, Namen und Liste, Quellenvermerk überall gleich, Nachladen mit Prüfsumme;
    seit 0.2.0 Dunkel-Werte und Kontrast, Dunkel-Regel als Datei, Auflösen der Kit-Farben, Reihenfolge und die Zuordnung in Einträge mit Rollen „Autorin“ und
    „Redaktion“ – Version, Protokoll, Status; seit 0.3.0 Beschriftungen: Pol der Unzugänglichkeit, Platzprüfung, Bereinigen, Bestandskarten unverändert,
    „Automatisch neu setzen“, Größe nach Fläche, Ton und Kontrast, Hinweislinie, Etikett, Zeilenumbruch, Telefon-Regel, Editor-Auszeichnung, Export,
    Text aus Datentabellen; seit 0.4.0 Darstellung: Bereinigen, Bestandskarten ohne neue Auszeichnung, Hover dezent/animiert (Pole, Hüllen, Skript),
    Schatten im Dunkeln, Pills mit Maßen, Radius, Kontrast und Telefon-Skalierung, Töne der Akzentfarbe mit Nachbarn verschieden und Kontrast).</p>
  <p><b>Website-Vorlagen</b> (seit 0.7.0, <code>Blueprint</code>): Filter des Cores (<code>Core\Blueprint</code>). <code>blueprint.source</code> meldet die
    Region der Quelle aus dem Ausschnitt der ersten Karte mit genau einem Land (Texte mit „NRW“ & Co. werden Platzhalter). <code>blueprint.export</code>:
    Abschnitt <code>gebietskarten</code> mit den Zeilen von <code>gebietskarten_maps</code> und <code>gebietskarten_regions</code> (Kontakt leer, Bild <code>null</code>).
    <code>blueprint.apply</code>: Zeilen mit ihren IDs (Blöcke verweisen auf die Karte), nur in eine Website ohne Karten, danach Platzhalter in Titel, Namen,
    Infotext (<code>Core\Blueprint\Placeholders::fill</code> mit <code>ctx.values</code>). <code>blueprint.region</code> (Schnelleinrichtung, Gebiet; <code>ctx.code</code> =
    Landesschlüssel): Ausschnitt jeder Karte mit Kreisen bzw. Gemeinden auf das Land, je Gebiet <code>Blueprint::EXAMPLE_UNITS</code> Flächen
    (eigene Gebiete über <code>Repo::saveAssignment</code>, Datentabellen über <code>EntryAssign::save</code>), Rückgabe je Karte
    <code>[&#39;task&#39; =&gt; &#39;Gebiete zuordnen: …&#39;, &#39;link&#39; =&gt; &#39;/admin/gebietskarten/{id}&#39;]</code> – der Core legt daraus eine Aufgabe an. Selbsttest: Abschnitt
    „Website-Vorlagen“ (nur in einer Website ohne Karten).</p>
  <p>Seit 0.7.1: Bei <code>source=table</code> schreibt <code>Blueprint::tableRegion()</code> das gebundene Feld neu (nur die Beispiel-Flächen, Namen bzw.
    Schlüssel; Mehrfachauswahl über <code>EntryAssign::value</code>) mit <code>Core\Data\Entries::save</code> – ohne Rechteprüfung, weil der Schritt Gebiet
    der Schnelleinrichtung bzw. <code>site:create</code> ihn auslöst. Demo-Einträge (<code>Core\Blueprint\Demo::isDemo</code>) heißen danach
    „{Einzahl der Tabelle} {erster Kreis}“ (Titel, Adresse, Nennungen im Eintrag und in Seiten). <code>blueprint.areas</code> (Export, <code>--check</code>):
    <code>places</code> (Kreise und kreisfreie Städte des Ausschnitts, Namen der Gebiete), <code>fields</code> (<code>tabelle.feld</code> der Flächen), <code>entries</code>
    (Titelfeld, ID → „Regionalgruppe Nord/Mitte/Süd“ nach der Breite der Flächen, <code>Blueprint::bandLabels()</code>), <code>rename</code> (alter → neuer Name).
    Eigene Gebiete heißen im Export „Gebiet Nord …“ und nach dem Regionswechsel nach ihrem ersten Kreis.</p>
  <p>Seit 0.7.2: Umbenennen nur an echten Verweisen über <code>Core\Blueprint\References</code> (<code>Blueprint::relink()</code> für Seiten und die
    Einträge der Tabelle), <code>rename</code> fällt weg. <code>blueprint.export</code> leert <code>labels</code> der Karten außer bei <code>demo=full</code>,
    <code>blueprint.region</code> immer. <code>Blueprint::spread($units, $n)</code>: Bänder nach Breite, je Band Fläche nahe Band- und Landesmitte plus
    Nachbar im Band, Flächen anderer Gebiete möglichst nicht angrenzend (<code>Render::neighbors</code>); Reihenfolge der Gebiete nach Nord/Mitte/Süd im
    Namen (<code>bandOrder()</code>). <code>nameParts()</code> liefert Ortsnamen auch aus Teilen.</p>
  <p>Seit 0.7.3: <code>Blueprint::unitValue($id, $units)</code> – eindeutige Schreibweise einer Fläche (Name, sonst Art + Name, sonst Schlüssel), geprüft
    mit <code>Bound::resolve</code>; Aufgaben mit Link auf umbenannte Einträge über <code>Core\Blueprint\References::renameTasks</code>.</p>
