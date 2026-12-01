<?php
/** Handbuch · Kapitel „Gebietskarten“ – Erweiterung „gebietskarten“ (Extension::docs('manual'), nach „Bilder & Dateien“). */
?>
  <p class="lead">Mit Gebietskarten fassen Sie Flächen einer Karte zu <b>Gebieten</b> zusammen – zum Beispiel Regionalgruppen eines Vereins,
    die Kreise eines Verbands oder Vertriebsgebiete – und zeigen sie mit dem Block <b>„Gebietskarte“</b> auf der Website. Die Erweiterung
    schaltet die Administration unter <b>Administration → Funktionen &amp; Erweiterungen</b> ein (Paket „Gebietskarten“).</p>
  <p>Gebietskarten sind keine Straßenkarten: Es gibt keine Adressen, keine Kacheln und kein Zoomen – nur Flächen. Für Standorte und
    Wegbeschreibungen nutzen Sie weiterhin den Block „Karte“. Die Kartendaten kommen vom Bundesamt für Kartographie und Geodäsie
    (frei nutzbar); der Quellenvermerk steht automatisch unter jeder Karte.</p>

  <h3 id="gebietskarten-anlegen">Karte anlegen</h3>
  <ol class="doc-steps">
    <li>Öffnen Sie <b>Gebietskarten</b> im Menü und füllen Sie <b>Neue Karte</b> aus: Titel, <b>Ebene</b> (Bundesländer, Kreise und
      kreisfreie Städte oder Gemeinden) und die <b>Bundesländer im Ausschnitt</b> (keine Auswahl = ganz Deutschland).</li>
    <li>Wählen Sie, woher die Gebiete kommen: <b>hier pflegen</b> (Name, Farbe, Link und Infos je Gebiet in dieser Seite) oder
      <b>aus einer Datentabelle</b> (ein Eintrag = ein Gebiet, siehe unten).</li>
    <li>Für die Ebene <b>Gemeinden</b> laden Sie die Kartendaten der Länder einmal nach: <b>Gebietskarten → Kartendaten</b>, Länder
      ankreuzen, <b>Ausgewählte laden</b>. Danach liegen sie auf Ihrem Server.</li>
  </ol>

  <h3 id="gebietskarten-gebiete">Gebiete bilden</h3>
  <p>Der Editor einer Karte hat drei Reiter: <b>Gebiete</b>, <b>Aussehen und Namen</b> und <b>Einstellungen</b>. Was Sie
    ändern, sammelt die Leiste unten („Nicht gespeichert: Zuordnung, Aussehen und Namen“) – <b>Speichern</b> sichert alles auf einmal
    (<kbd>⌘</kbd>/<kbd>Strg</kbd>+<kbd>S</kbd>), <b>Verwerfen</b> nimmt alles zurück.</p>
  <ol class="doc-steps">
    <li>Unter <b>Gebiete</b> legen Sie mit <b>Neues Gebiet</b> die Gebiete an (z. B. „Region Nord“). Bei Karten aus einer Datentabelle
      entsteht dabei ein Eintrag als <b>Entwurf</b> – Sie können ihm sofort Flächen geben und ihn mit <b>Veröffentlichen</b> freischalten.</li>
    <li>Klicken Sie ein Gebiet in der Liste an – es ist dann umrahmt, und seine Flächen sind auf der Karte umrandet. Klicken Sie auf
      Flächen der Karte oder fahren Sie mit gedrückter Maustaste darüber („malen“). Flächen anderer Gebiete wechseln zum gewählten
      Gebiet; ein Klick auf eine Fläche des gewählten Gebiets gibt sie frei.</li>
    <li>Beim Zeigen nennt die Karte Fläche und Gebiet („Wesel – Niederrhein“). <kbd>Alt</kbd>+Klick gibt eine Fläche frei,
      <kbd>⇧</kbd>+Klick wählt das Gebiet der Fläche (Pipette). Geänderte, noch nicht gespeicherte Flächen sind gestrichelt;
      <b>Rückgängig</b> und <b>Wiederholen</b> (<kbd>⌘</kbd>/<kbd>Strg</kbd>+<kbd>Z</kbd>) nehmen ganze Schritte zurück.</li>
    <li><b>Mit der Tastatur:</b> In der Liste der Flächen (z. B. „Kreise“) suchen Sie nach Name oder Schlüssel – Treffer werden auch
      auf der Karte markiert – und schalten die Zugehörigkeit zum gewählten Gebiet mit <kbd>Enter</kbd> bzw. der <kbd>Leertaste</kbd> um.</li>
  </ol>
  <p><b>Zoomen:</b> Über der Arbeitskarte zeigt <b>Ganze Karte</b> bzw. <b>Auf die Gebiete</b> den passenden Ausschnitt. Mit dem
    Schalter <b>Zoomen</b> zoomen Sie frei – mit dem Scrollrad, mit zwei Fingern oder mit <b>−</b>/<b>+</b>; Ziehen verschiebt dann die
    Karte, ein Klick ordnet weiter zu, <b>Einpassen</b> zeigt wieder alle Gebiete. Ist der Schalter aus, scrollt die Seite wie gewohnt und
    Ziehen malt – der Ausschnitt bleibt stehen. Das ändert nur Ihre Ansicht zum Bearbeiten, nicht die Website.</p>
  <p><b>Gewähltes Gebiet:</b> Unter der Liste der Gebiete benennen Sie das gewählte Gebiet um; bei Karten aus einer
    Datentabelle führt „Eintrag bearbeiten“ zum Eintrag (offene Änderungen werden vorher gespeichert). Bei eigenen Gebieten öffnet
    <b>Weitere Angaben</b> Link, Infotext, Bild und Kontakt unter der Karte – sie wechseln mit dem gewählten Gebiet. <b>Flächen per
    Schlüssel</b> übernimmt eine Liste amtlicher Schlüssel.</p>
  <p><b>Ein Speichern für alles:</b> Die Leiste unten nennt, was noch offen ist (Zuordnung, Namen, Angaben zu einzelnen Gebieten …), und
    speichert alles zusammen – auch Angaben mehrerer Gebiete.</p>

  <h3 id="gebietskarten-farben">Farben</h3>
  <p>Alle Farben stehen im Reiter <b>Farben</b> (Unterreiter <i>Gebiete</i>, <i>Grundkarte und Linien</i>, <i>Flächen</i>) – mit derselben Arbeitskarte wie unter Gebiete. Es gilt immer: <b>eigene Farbe einer Fläche</b>
    vor <b>Farbe des Gebiets</b> vor <b>Automatisch</b> (Palette, Nachbarn nie gleich).</p>
  <ul>
    <li><b>Farbe der Gebiete:</b> Gebiet in der Liste oder auf der Karte anklicken, dann eine Farbe wählen – Auto, eine Farbe des Kits, der Palette
      oder mit der Pipette eine eigene Farbe (hell und optional im Dunkeln). Der Kontrast der Namen steht darunter. Bei Karten aus einer Datentabelle
      steht dort, wo die Farbe gespeichert wird (Farbfeld des Eintrags oder – ohne Farbfeld – die Karte).</li>
    <li><b>Automatische Farben:</b> Palette (gut unterscheidbar) oder Töne der Akzentfarbe – für alle Gebiete ohne eigene Farbe.</li>
    <li><b>Grundkarte und Linien:</b> Farbe der Flächen ohne Gebiet, des Rands und der Grenzen innerhalb – Auto (aus dem Kit), eine Farbe des Kits oder
      mit der Pipette eine eigene Farbe (hell und im Dunkeln). Links steht dabei die Karte wie auf der Website.</li>
    <li><b>Einzelne Flächen:</b> im Unterreiter <i>Flächen</i> Farbe wählen und Flächen anklicken oder übermalen; <kbd>Alt</kbd>+Klick bzw.
      „entfernen“ in der Liste nimmt die Farbe zurück.</li>
    <li><b>Hell</b>/<b>Dunkel</b> über der Karte zeigt die Farben so, wie Besucher sie im jeweiligen Farbschema sehen – vom Server berechnet wie auf der Website.</li>
  </ul>
  <p>Noch nicht gespeicherte Farben und Zuordnungen zeigt auch die Karte unter <b>Aussehen und Namen</b> schon an.</p>

  <h3 id="gebietskarten-livetest">Live-Test</h3>
  <p>Der Reiter <b>Live-Test</b> zeigt die Karte so, wie sie sich auf der Website verhält – mit allen noch nicht gespeicherten Änderungen:
    Hover-Effekt, Namen <i>beim Überfahren</i>, Info-Fenster und Bedienung per Tastatur. Oben wählen Sie die Breite (Desktop, Tablet,
    Telefon), das Klick-Verhalten (Link oder Info-Fenster – wie im Block „Gebietskarte“) und Hell/Dunkel. Links werden hier nur angezeigt
    („Würde öffnen: …“), nicht geöffnet.</p>
  <p><b>Namen</b> (Reiter Aussehen und Namen): <i>Immer</i>, <i>Beim Überfahren</i> (nur solange die Maus auf dem Gebiet liegt oder es per
    Tastatur angesteuert ist; auf Touch-Geräten immer) oder <i>Nie</i>. <b>Linien:</b> Rand der Gebiete und Grenzen innerhalb – Stärke per
    Schieberegler oder als Zahl in Pixeln.</p>
  <p>Auf dem Tablet und dem Telefon steht die Liste der Gebiete über der Karte, die Flächenliste darunter.</p>
  <p><b>Reihenfolge der Gebiete:</b> Ziehen Sie ein Gebiet in der Liste rechts am Griff an eine andere Stelle, nutzen Sie die Pfeil-Knöpfe
    oder – mit dem Fokus auf dem Namen – <kbd>Alt</kbd>+<kbd>↑</kbd> bzw. <kbd>Alt</kbd>+<kbd>↓</kbd>. Die Reihenfolge wird sofort gespeichert und gilt für die
    Liste und Legende auf der Website; Gebiete mit „Automatisch (Palette)“ bekommen ihre Farbe nach der Position.</p>
  <p><b>Automatische Farben:</b> Die Palette hat elf gut unterscheidbare Farben (auch bei Farbsehschwäche) – Grau wird nie automatisch vergeben,
    damit kein Gebiet wie „nicht zugeordnet“ aussieht (von Hand bleibt es wählbar). Gebiete mit gemeinsamer Grenze bekommen immer verschiedene
    Farben; erst wenn alle Farben vergeben sind, wiederholt sich eine – und dann nur bei Gebieten, die nicht aneinandergrenzen. Auf allen
    Palettenfarben erreichen die Namen in der Karte hell und dunkel mindestens 4,5:1 Kontrast. Statt der bunten Palette können Sie unter
    <a href="#gebietskarten-darstellung">Darstellung</a> auch <i>Töne der Akzentfarbe</i> wählen.</p>
  <p>Ein Klick auf den Namen eines Gebiets öffnet seine Angaben: <b>Name</b>, <b>Farbe</b> (Design-Farben des Kits, die Palette oder eine
    eigene Farbe), <b>Link</b> (über die Linkauswahl, z. B. die Seite der Regionalgruppe), <b>Infotext</b>, <b>Bild</b> aus der Mediathek
    und <b>Kontakt</b>. Design-Farben und Palette passen sich hell und dunkel automatisch an.</p>
  <p><b>Eigene Farben im Dunkeln:</b> Zu einer eigenen Farbe können Sie im Feld <b>Eigene Farbe im Dunkeln</b> einen zweiten Wert angeben. Bleibt es
    leer, leitet Studio den Wert automatisch ab – passend zum dunklen Hintergrund Ihres Kits und so dunkel, dass die Namen in der Karte mindestens
    4,5:1 Kontrast haben. Unter den Farbfeldern sehen Sie den Kontrast der Beschriftung hell und im Dunkeln; liegt er unter 4,5:1, steht ein Hinweis
    daneben. Ihre eigene helle Farbe ändert Studio nie. Ob die Website überhaupt dunkel erscheint, stellen Sie unter <b>Design</b> ein („Dunkelmodus anbieten“).</p>
  <p><b>Aussehen und Namen</b> ist ein Reiter mit einer Karte, die zeigt, was Besucher sehen – auch den Hover-Effekt beim Überfahren
    („Effekt zeigen“ führt ihn einmal vor). Jede Einstellung rechts – Ausschnitt, Flächen ohne Gebiet, Namen, Stil, Farben – wirkt sofort;
    Namen ziehen Sie direkt an ihren Platz. Unter <b>Gewähltes Gebiet</b> steht bei jeder Einstellung, was für alle Gebiete gilt
    („Wie alle Gebiete: Mittel“). Weicht ein Gebiet ab, ist das Feld als <b>Eigene Einstellung</b> markiert – <b>zurücksetzen</b> nimmt die
    Abweichung zurück.</p>
  <p><b>Ausschnitt:</b> Unter <b>Aussehen und Namen</b> wählen Sie ganz oben <b>Ganze Karte</b> oder <b>Nur die Gebiete</b> – dann schneidet die
    Karte auf die zugeordneten Flächen zu, etwa wenn auf einer Deutschlandkarte nur ein paar Städte ein Gebiet haben. <b>Flächen ohne Gebiet</b>: <i>Alle</i> grau zur
    Orientierung, <i>Nur dazwischen</i> (nur Lücken, die ringsum von der Auswahl umschlossen sind) oder <i>Keine</i>. Die Vorschau zeigt jede
    Änderung sofort. Unabhängig davon zoomt <b>Auf die Gebiete</b> über der Arbeitskarte (Reiter Gebiete) nur Ihre Ansicht zum Bearbeiten.</p>
  <p>Unter <b>Einstellungen</b> (<i>Inhalt der Karte</i>) legen Sie fest, ob die Grenzen innerhalb der Gebiete zu
    sehen sind (Gestaltung: siehe <a href="#gebietskarten-darstellung">Darstellung</a> und <a href="#gebietskarten-beschriftungen">Beschriftungen</a>)
    und ob die Liste der Gebiete unter der Karte steht.</p>

  <h3 id="gebietskarten-darstellung">Darstellung</h3>
  <p>Wie die Karte aussieht und reagiert, stellen Sie je Karte im Abschnitt <b>Darstellung</b> ein. Links steht die Vorschau wie auf der Website (mit den
    Schaltern <b>Hell</b> und <b>Dunkel</b>); jede Änderung sehen Sie sofort – den Hover-Effekt, indem Sie mit der Maus über die Vorschau fahren.
    Gespeichert wird mit <b>Darstellung speichern</b>. Das Kit liefert nur die Standardwerte (Farben, Schatten); alles Übrige entscheiden Sie hier.</p>
  <ul>
    <li><b>Hover- und Fokus-Effekt</b> – was passiert, wenn jemand mit der Maus über ein Gebiet fährt oder es mit der Tastatur (<kbd>Tab</kbd>) ansteuert:
      <i>keiner</i> (wie bisher), <i>dezent</i> (die übrigen Gebiete treten zurück) oder <i>animiert</i> (das Gebiet hebt sich mit einer weichen,
      leicht federnden Bewegung samt Schatten aus der Karte, sein Name geht mit). Auf Telefon und Tablet bleibt es beim Antippen wie gewohnt. Wer im
      Betriebssystem „Bewegung reduzieren“ eingestellt hat, sieht bei <i>animiert</i> keine Bewegung, nur einen ruhigen Schatten.</li>
    <li><b>Schatten unter der Karte</b> – ein weicher Schatten unter der ganzen Karte, im dunklen Farbschema etwas kräftiger.</li>
    <li><b>Automatische Farben</b> – für alle Gebiete mit der Farbe „Automatisch“ (auch Karten aus einer Datentabelle ohne Farbfeld): die
      <i>Palette</i> mit gut unterscheidbaren Farben oder <i>Töne der Akzentfarbe</i> – helle und kräftige Abstufungen der Akzentfarbe Ihres Kits,
      hell und dunkel passend. Nachbargebiete bekommen immer verschiedene Töne; liegt ein Ton so, dass weder helle noch dunkle Schrift 4,5:1 erreicht,
      passt Studio ihn leicht an.</li>
    <li><b>Beschriftungen</b> – Schriftgröße, Stil und Großbuchstaben für die ganze Karte (je Gebiet abweichend unter <a href="#gebietskarten-beschriftungen">Beschriftungen</a>)
      und <b>Schatten unter Pill-Beschriftungen</b>. Die Stile <i>Pill hell</i> (Fläche und Schrift des Kits, feiner Rand) und <i>Pill dunkel</i>
      (dunkler Akzent, helle Schrift) setzen den Namen auf ein abgerundetes Etikett; beim Hover-Effekt <i>animiert</i> hebt es sich mit dem Gebiet,
      sein Schatten wächst mit.</li>
  </ul>
  <p>Karten, die vor Version 0.4.0 angelegt wurden, bleiben unverändert: kein Hover-Effekt, kein Schatten, Palette wie bisher.</p>

  <h3 id="gebietskarten-beschriftungen">Beschriftungen</h3>
  <p>Die Namen in der Karte gestalten Sie im Abschnitt <b>Beschriftungen</b> unter der Karte. Er zeigt die Karte wie auf der Website (mit den
    Schaltern <b>Hell</b> und <b>Dunkel</b>); rechts stellen Sie das gewählte Gebiet ein. Ein Klick auf ein Gebiet oder eine Beschriftung wählt es aus.</p>
  <ul>
    <li><b>Beschriftung</b> – <i>wie Karte</i>, <i>zeigen</i> oder <i>ausblenden</i>. So können Sie die Namen der Karte ausschalten und nur einzelne Gebiete
      beschriften – oder umgekehrt. Ausgeblendete Beschriftungen erscheinen im Editor blass, damit Sie sie wiederfinden.</li>
    <li><b>Text</b> – leer bedeutet: der Name des Gebiets. Für lange Namen tragen Sie einen Kurznamen ein („Oberbayern-Süd“ statt „Regionalgruppe
      Oberbayern-Süd und Werdenfelser Land“) oder brechen mit <kbd>Enter</kbd> um (höchstens drei Zeilen). Liste, Info-Fenster und Screenreader nennen
      weiter den vollen Namen.</li>
    <li><b>Lage</b> – ziehen Sie die Beschriftung mit der Maus (oder dem Finger) an ihren Platz. Mit der Tastatur: <kbd>Tab</kbd> bis zur Beschriftung,
      dann die Pfeiltasten (<kbd>Umschalt</kbd>+Pfeil für große Schritte). <b>Lage zurücksetzen</b> stellt die automatische Lage wieder her.</li>
    <li><b>Hinweislinie</b> – für kleine Gebiete wie eine kreisfreie Stadt: Der Text steht außerhalb, eine dünne Linie führt zu einem Punkt im Gebiet.
      Text und Ankerpunkt verschieben Sie getrennt (der Ankerpunkt ist ein eigener Griff, auch mit der Tastatur).</li>
    <li><b>Schriftgröße</b> (Klein, Mittel, Groß oder <i>automatisch nach Fläche</i> – die größte, die ganz ins Gebiet passt), <b>Stil</b> und
      <b>Großbuchstaben</b> – je Gebiet oder <i>wie Karte</i>.</li>
  </ul>
  <p><b>Stile:</b> <i>Automatisch hell oder dunkel</i> wählt je Gebiet die Schriftfarbe mit dem besseren Kontrast zur Gebietsfarbe – hell und im
    dunklen Farbschema getrennt. <i>Schrift des Kits mit Kontrastrand</i> ist die bisherige Darstellung, <i>dunkel</i> und <i>hell</i> legen die
    Schriftfarbe fest, <i>Etikett</i> setzt den Namen auf ein dunkles Schild, <i>Pill hell</i> und <i>Pill dunkel</i> auf ein abgerundetes Etikett
    (siehe <a href="#gebietskarten-darstellung">Darstellung</a>). Rechts sehen Sie Größe, Schriftfarbe und den Kontrast hell und im Dunkeln;
    unter 4,5:1 erscheint eine Warnung, ebenso, wenn der Text nicht ganz in sein Gebiet passt.</p>
  <p>Die Voreinstellungen der ganzen Karte (Schriftgröße, Stil, Großbuchstaben) stehen unter <a href="#gebietskarten-darstellung">Darstellung</a>,
    die Namen an/aus unter <b>Einstellungen der Karte</b>.
    Änderungen sehen Sie sofort in der Karte; sie gelten erst nach <b>Beschriftungen speichern</b>.</p>
  <p><b>Automatische Lage:</b> Studio setzt jeden Namen in die Mitte der größten freien Fläche seines Gebiets – auch bei Gebieten mit Ausbuchtungen,
    bei denen der Schwerpunkt außerhalb läge. Karten, die vor Version 0.3.0 angelegt wurden, behalten ihre bisherige Lage, damit sich auf der Website nichts
    verschiebt. Mit <b>Automatisch neu setzen</b> stellen Sie eine Karte auf die neue Berechnung um (von Hand gesetzte Lagen gehen dabei verloren,
    eigene Texte und Stile bleiben).</p>
  <p><b>Auf dem Telefon</b> (Karte schmaler als rund 576 Pixel) wird die Schrift größer, damit sie lesbar bleibt. Passt ein Name dann nicht
    mehr ganz in sein Gebiet, nimmt er die nächstkleinere Größe; passt auch die kleinste nicht – und bei allen Namen mit Hinweislinie –, entfällt er dort.
    Die Namen stehen weiter an den Gebieten (Screenreader, Tastatur) und in der Liste unter der Karte. Das gilt für Karten mit der neuen automatischen Lage.</p>
  <p><b>Karten aus einer Datentabelle:</b> Lage und Gestaltung speichert die Karte je Eintrag. Für den Text können Sie unter <b>Einstellungen der Karte</b>
    ein Feld der Tabelle wählen (<b>Beschriftung in der Karte</b>, Text oder Textfeld, z. B. „Kurzname“): Dann steht der Text im Eintrag – sichtbar und
    änderbar auch in der Datentabelle – und <b>Beschriftungen speichern</b> schreibt ihn mit Version und Protokoll in den Eintrag, sofern Ihre Rolle den
    Eintrag ändern darf.</p>

  <h3 id="gebietskarten-block">Block „Gebietskarte“</h3>
  <table class="doc-table">
    <tr><th>Einstellung</th><th>Wirkung</th></tr>
    <tr><td>Karte</td><td>Welche Gebietskarte erscheint.</td></tr>
    <tr><td>Darstellung</td><td><b>Übersicht</b> aller Gebiete · <b>ein Gebiet hervorheben</b> (Auswahl darunter) · <b>Gebiet dieser Seite</b> (das Gebiet,
      dessen Link auf diese Seite oder eine übergeordnete zeigt – praktisch für die Seiten der einzelnen Regionalgruppen) · <b>Gebiet dieser
      Website</b> (Datentabelle mit Feld „Website“, siehe unten). Die übrigen Gebiete erscheinen gedämpft.</td></tr>
    <tr><td>Klick auf ein Gebiet</td><td><b>Link öffnen</b> · <b>Info-Fenster</b> mit Bild, Infotext, Kontakt und Link · <b>nichts</b> (nur ansehen).</td></tr>
    <tr><td>Liste der Gebiete</td><td>Unter der Karte zeigen oder nur für Screenreader. Die Liste ist immer da – auch ohne JavaScript und für
      Menschen, die die Karte nicht sehen.</td></tr>
  </table>
  <p>Jedes Gebiet ist mit der Tastatur erreichbar (<kbd>Tab</kbd>), <kbd>Enter</kbd> öffnet den Link bzw. das Info-Fenster, <kbd>Esc</kbd> schließt es.</p>

  <h3 id="gebietskarten-daten">Gebiete aus einer Datentabelle</h3>
  <p>Haben Sie Ihre Gruppen schon als Datentabelle (z. B. „Regionalgruppen“ mit Ansprechpartnern), wählen Sie bei der Karte <b>aus einer
    Datentabelle</b> und dann unter <b>Einstellungen der Karte</b> die Tabelle und das <b>Feld mit den Flächen</b>. Darin stehen die Kreise
    bzw. Gemeinden des Eintrags – als Namen („Wesel, Kleve“) oder amtliche Schlüssel („05170“), durch Komma oder Zeilenumbruch getrennt.
    Name, Farbe, Link, Infotext, Bild und Kontakt können ebenfalls aus Feldern kommen; ohne Link-Feld verlinkt die Detailseite des Eintrags.
    Angaben, die zu keiner Fläche passen, zeigt die Karte in der Verwaltung als Hinweis an.</p>
  <p><b>Per Klick zuordnen:</b> Auch bei Karten aus einer Datentabelle wählen Sie oben bei <b>Zuordnen zu</b> einen Eintrag und klicken auf die
    Flächen (oder nutzen die Liste rechts mit der Tastatur). <b>Zuordnung speichern</b> schreibt das Feld mit den Flächen in die betroffenen Einträge –
    genau so, als hätten Sie den Eintrag in der Datentabelle bearbeitet: mit Version (Notiz „Gebietskarte …: Flächen per Klick zugeordnet“), Eintrag im
    Protokoll und unverändertem Status. Es gelten die Rechte Ihrer Rolle: Sie brauchen „Daten bearbeiten“ für die Tabelle; veröffentlichte Einträge
    ändert nur, wer auch veröffentlichen darf. Einträge, die Sie nicht ändern dürfen (oder die zu einer anderen Website des Netzwerks gehören), sind mit
    einem Schloss markiert – ihre Flächen bleiben, wie sie sind. Das Feld muss eine Mehrfachauswahl, ein Text- oder ein Textfeld sein; Studio schreibt
    die Flächen so, wie die Tabelle es schon hält (Namen oder Schlüssel), und lässt Angaben außerhalb dieser Karte stehen.</p>
  <p><b>Netzwerk mit mehreren Websites:</b> Eine geteilte Datentabelle funktioniert genauso. Jede Website legt ihre eigene Karte auf die geteilte
    Tabelle an. Mit dem Feld <b>Website</b> (Schlüssel oder Adresse der Website) hebt die Darstellung „Gebiet dieser Website“ auf jeder Website
    ihr eigenes Gebiet hervor.</p>

  <h3 id="gebietskarten-ki">Mit einem KI-Agenten (MCP)</h3>
  <p>Ein KI-Agent mit Zugang zur Website (Handbuch &amp; Hilfe → KI-Agenten) kann Gebietskarten lesen und pflegen: Karten und Gebiete
    auflisten, Gemeinden und Kreise per Name finden, Karten und Gebiete anlegen, Flächen zuordnen, Farben setzen (Gebiete,
    einzelne Flächen, Palette) und das Aussehen einstellen (Ausschnitt, Namen, Linien, Hover) – z. B. „Leg die Regionalgruppe
    Niederrhein an und ordne ihr die Kreise Wesel und Kleve zu.“ Bei Karten aus einer Datentabelle legt er den Eintrag an und schreibt
    die Flächen in dessen Feld (auch bei Entwürfen; auf der Karte erscheint das Gebiet, sobald der Eintrag veröffentlicht ist).
    Mehrdeutige Namen (etwa „Neustadt“) fragt er mit den Kandidaten nach. Eine Fläche gehört immer nur einem Gebiet: Wer sie einem
    anderen Gebiet zuordnet, nimmt sie dem bisherigen weg. Ändern geht nur mit einem Zugang mit direkter Ausführung – bei „zur
    Freigabe“ meldet der Agent, dass es so nicht geht.</p>

  <h3 id="gebietskarten-grafik">Als Grafik weiterbearbeiten</h3>
  <p>Der Knopf <b>Als Grafik weiterbearbeiten</b> legt die Karte als SVG in der Mediathek ab (mit festen Farben, Namen und Quellenvermerk) und
    öffnet sie im Grafik-Editor, wenn er eingeschaltet ist – etwa für ein Plakat oder einen Social-Media-Beitrag. Ohne Grafik-Editor heißt der Knopf
    <b>Als SVG in die Mediathek</b>. Die Datei ist danach unabhängig von der Karte.</p>

  <h3 id="gebietskarten-quelle">Quellenvermerk</h3>
  <p>Die Kartendaten stehen unter der Datenlizenz Deutschland – Namensnennung 2.0. Studio setzt den Quellenvermerk nach den Bedingungen des BKG
    automatisch und überall gleich: unter jede Karte und in die Vorschau als „Kartengrundlage: © BKG (Jahr) dl-de/by-2-0, Datenquellen, vereinfacht“
    (mit Links), in jeden SVG-Export, die Mediathek und den Grafik-Editor mit den Adressen statt Links. Entfernen Sie ihn im Grafik-Editor nicht.
    Ältere Exporte behalten ihren damaligen Text – exportieren Sie die Karte bei Bedarf neu.</p>
  <p><b>„In deiner Nähe“:</b> Ist eine Karte an eine Datentabelle gebunden (z. B. Regionalgruppen), finden die Blöcke Personen, Nächste Termine und
    Datenliste mit „In deiner Nähe“ über diese Karte die zuständige Gruppe: Besucher geben einen Ort oder Kreis ein, gezeigt werden zuerst die Termine bzw.
    Ansprechpersonen der Gruppe, zu deren Gebiet der Ort gehört, danach Einträge im Umkreis. Mit dem Feld „Website“ (Netzwerk) findet der Verband so den
    zuständigen Landesverein. Postleitzahlen (auch „47495 Rheinberg“) findet die Erweiterung offline über eine mitgelieferte Tabelle (GeoNames, CC BY 4.0) –
    ohne Anfragen an Dritte; reicht eine PLZ über Kreisgrenzen, zählen alle betroffenen Kreise. Die Online-Suche des Cores ist dafür nicht nötig.
    Gemeindenamen (z. B. Gevelsberg) findet die Karte erst mit den Gemeindedaten der Länder – der Editor einer Karte mit Datentabelle bietet dafür
    „Gemeindedaten laden“ an. Gruppen ohne eigenen Kartenpunkt nehmen für den Umkreis die Mitte ihres Gebiets – so erscheinen nach der zuständigen
    auch die Nachbargruppen.</p>

  <h3 id="gebietskarten-vorlagen">Website-Vorlagen</h3>
  <p>Legt die Netzwerk-Verwaltung aus einer Website eine Website-Vorlage an, gehen die Karten und ihre Gebiete mit – ohne Ansprechpersonen und
    Bilder. Wählt die neue Website in der Schnelleinrichtung ihr Gebiet (z. B. Hessen), zeigt jede Karte mit Kreisen bzw. Gemeinden das neue
    Land; die Beispiel-Gebiete bekommen je zwei Kreise, der Rest bleibt grau. Eine Aufgabe „Gebiete zuordnen“ führt zur Karte.</p>
  <p>Kommen die Gebiete aus einer Datentabelle (z. B. Regionalgruppen), bekommen die Einträge im Feld mit den Flächen die Beispiel-Kreise des
    neuen Landes; die Kreise der Vorlage fallen weg. Die Namen der Gebiete der Quelle (Landschaften, Städte) gehen nicht mit: In der Vorlage heißen
    sie nach ihrer Lage („Regionalgruppe Nord“), in der neuen Website nach ihrem ersten Kreis („Regionalgruppe Darmstadt“) – zum Umbenennen.
    Umbenannt werden nur Titel, Adresse und Links auf den Eintrag – derselbe Name in einem Satz bleibt stehen. Beim Export meldet die Prüfung
    der Texte Orts-, Kreis- und Landschaftsnamen der Quell-Region je Absatz; die neue Website bekommt dafür eine Aufgabe. Die Beispiel-Flächen
    liegen über das Land verteilt (Nord, Mitte, Süd), eigene Beschriftungen der Vorlage werden zurückgesetzt.</p>
