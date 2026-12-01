# Changelog – Gebietskarten (`klxm/studio-gebietskarten`)

## 0.12.0 (2026-12-01)

- Ein Speichern für alles: „Weitere Angaben“ eines Gebiets gehören zur gemeinsamen Leiste („Nicht gespeichert: Zuordnung, Angaben zu
  „Nord“), der zweite Knopf „Angaben speichern“ entfällt. Die Angaben folgen dem gewählten Gebiet, ohne die Seite neu zu laden.
- Fehler behoben: „Angaben speichern“ schrieb Name, Farbe und Flächen mit dem Stand vom Laden der Seite zurück und überschrieb so
  gerade gespeicherte Änderungen. Die Angaben speichern jetzt nur noch Link, Infotext, Bild und Kontakt.
- Amtliche Schlüssel: „Flächen per Schlüssel“ im Seitenfeld übernimmt eine Liste auf die Karte. Leerer Name gilt nicht, Enter speichert.
- Rückfragen (Löschen) erscheinen bei offenen Änderungen nur noch einmal; „Eintrag bearbeiten“ sichert offene Änderungen vorher.

## 0.11.3 (2026-11-30)

- Seiten-Editor: Block verlinkt in die Verwaltung (`admin_links`, KLXM Studio `Core\Blocks\AdminLinks`; ältere Kerne ignorieren die Angabe).

## 0.11.2 (2026-11-30)

- Reiter „Farben“ in Unterreitern: Gebiete · Grundkarte und Linien · Flächen. „Grundkarte und Linien“ zeigt links die große
  Karte wie auf der Website (statt kleiner Vorschau), „Flächen“ schaltet das Einfärben gleich ein.
- Liste der einzeln eingefärbten Flächen zeigt gespeicherte Farben gleich beim Öffnen (bisher erst nach einer Änderung).

## 0.11.1 (2026-11-30)

- Farbe der Flächen ohne Gebiet und der Linien steht jetzt im Reiter „Farben“ (Karte „Grundkarte und Linien“) – mit kleiner Vorschau.
- Editor: lange Gebietsnamen werden gekürzt und verbreitern die Seitenspalte nicht mehr (waagerechtes Scrollen).
- Reiter „Farben“ direkt geöffnet oder neu geladen: die Arbeitskarte erscheint wieder.

## 0.11.0 (2026-11-30)

- **Grundkarte und Linien in eigener Farbe:** Reiter „Aussehen und Namen“ – Farbe der Flächen ohne Gebiet, des Rands und der Grenzen
  innerhalb: automatisch (wie bisher), eine Farbe des Kits oder eine eigene Farbe (hell und im Dunkeln). Gilt auch für Vorschau,
  Export als Grafik und MCP (`set_area_look`: `rest_color`, `edge_color`, `inner_color`). Bestehende Karten unverändert.
- Editor: kein waagerechtes Scrollen mehr auf schmalen Bildschirmen (Safari). Fehlende englische Texte ergänzt.

## 0.10.1 (2026-11-30)

- **MCP angeglichen:** neue Werkzeuge `set_area_colors` (Farben der Gebiete, einzelner Flächen, automatische Palette) und `set_area_look`
  (Ausschnitt, Flächen ohne Gebiet, Namen immer/beim Überfahren/nie, Linienstärken, Hover, Schatten, Liste, Stil der Namen);
  `get_area_map` liefert Farben, eingefärbte Flächen und Aussehen mit.

## 0.10.0 (2026-11-30)

- **Editor verständlicher:** Reiter Gebiete · Aussehen und Namen · Einstellungen statt vier Abschnitten mit drei Karten;
  eine Speicherleiste für alles (⌘/Strg+S, Verwerfen) statt vier Knöpfen.
- **Zuordnen wie Malen:** Gebiete als Farbtöpfe (gewähltes Gebiet umrahmt, seine Flächen umrandet), Klick oder mit gedrückter
  Maustaste malen, Hinweis „Fläche – Gebiet“ beim Zeigen, Alt+Klick gibt frei, Umschalt+Klick wählt das Gebiet der Fläche,
  ungespeicherte Flächen gestrichelt, Rückgängig/Wiederholen je Schritt. Flächenliste mit Umschalt-Knöpfen; die Suche markiert
  Treffer auf der Karte.
- **Neue Gebiete bei Datentabellen** direkt im Editor: Eintrag als Entwurf (Name, Farbe), Flächen zuordnen, dann veröffentlichen.
- Tablet und Telefon: Gebiete über der Karte, Flächenliste darunter.
- **Ausschnitt prominent mit Live-Vorschau:** unter „Aussehen“ ganz oben „Ganze Karte / Nur die Gebiete“ und der Schalter „Flächen
  ohne Gebiet zeigen“ (vorher versteckt in den Einstellungen; `Repo::LOOK` um `fit`, `rest`). Über der Arbeitskarte „Ganze Karte /
  Auf die Gebiete“ (nur die Ansicht im Editor, gemerkt im Browser).
- **Aussehen und Namen in einem Reiter mit einer Karte:** Ausschnitt, Flächen ohne Gebiet, Namen (Schalter, Größe, Stil), Name je Gebiet,
  Farben und Hover wirken sofort in derselben Karte; „Wie auf der Website“ zeigt sie mit Hover. Ein Entwurf, ein Speichern
  (`POST …/beschriftung` mit `options` und `show`).
- **Flächen ohne Gebiet: Alle · Nur dazwischen · Keine** – „Nur dazwischen“ zeigt nur Lücken, die ringsum von der Auswahl umschlossen
  sind (Option `gaps`).
- Namen bleiben immer ganz im Bild (vorher konnte ein von Hand gesetzter Name nach dem Zuschneiden am Rand abgeschnitten werden).
- **Reiter „Live-Test“:** Karte wie auf der Website mit allen offenen Änderungen – Hover, Namen beim Überfahren, Info-Fenster, Tastatur;
  Breite Desktop/Tablet/Telefon, Klick Link/Info-Fenster, Hell/Dunkel; Links nur angezeigt (`POST …/beschriftung` mit `live`).
- **Namen: Immer · Beim Überfahren · Nie** (Option `names`, Website: Klasse `gk--labhover`, Skript blendet beim Zeigen/Fokus ein,
  Touch-Geräte immer) statt Schalter „Namen zeigen“.
- **Linien mit Schieberegler und Zahl:** Rand der Gebiete (`edge`) und Grenzen innerhalb (`lines_w`) in 0,2-px-Schritten
  (Klassen `gk-ew-N`/`gk-lw-N`, Standard ohne Klasse – Bestandskarten unverändert); „Grenzen innerhalb“ und „Liste unter der Karte“
  von Einstellungen nach Aussehen.
- **Reiter „Farben“:** alle Farben an einer Stelle – Farbe der Gebiete (Farbfelder für Kit, Palette, Auto, Pipette), automatische Palette,
  einzelne Flächen einfärben (Liste mit „entfernen“), Regel „Fläche vor Gebiet vor Automatisch“. Die Arbeitskarte wandert zwischen
  „Gebiete“ und „Farben“; wirksame Farben hell/dunkel rechnet der Server (`POST …/farben` mit `draft`), auch die Vorschau unter „Aussehen“
  zeigt offene Farben und Zuordnung. Die Palette ist aus „Aussehen“ nach „Farben“ gewandert.
- **Farben je Gebiet und je Fläche:** Seitenfeld „Gewähltes Gebiet“ mit Name und Farbe (Kit-Farbe, Palette, eigene Farbe hell/dunkel,
  Kontrast); bei Datentabellen im Farbfeld des Eintrags, ohne Farbfeld in der Karte (Spalte `paint`, `POST …/farben`). Werkzeug
  „Fläche einfärben“ für einzelne Flächen (paint.u, eigene Ebene über dem Gebiet, Dunkel-Wert automatisch, CSP ohne style).
  Name und Farbe stehen nur noch dort (nicht mehr zusätzlich im Formular „Weitere Angaben“).
  Farbauswahl mit echten Farbfeldern (Kit, Palette, Automatisch, Pipette für eigene Farben); Arbeitskarte mit Hell/Dunkel.
- **Aussehen ohne Umschalten:** eine Karte wie auf der Website – mit Hover, Schatten und verschiebbaren Namen; „Effekt zeigen“.
  Bei „Gewähltes Gebiet“ zeigt jede Einstellung den geerbten Wert („Wie alle Gebiete: …“), Abweichungen sind markiert und
  lassen sich zurücksetzen. Ausgeblendete Namen erscheinen nur am gewählten Gebiet; Warnrahmen nur dort.
- Formulare der Seite (Neues Gebiet, Veröffentlichen, Weitere Angaben) sichern vorher alle offenen Änderungen der Leiste.
- **Arbeitskarte zoombar** mit Schalter „Zoomen“: Scrollrad, Pinch, −/+, Einpassen; Ziehen verschiebt, Klick ordnet weiter zu. Ohne
  Schalter scrollt die Seite wie gewohnt und Ziehen malt. Umrandungen (gewähltes Gebiet, ungespeichert, Zeigen) als eigene Ebene –
  gleich dick, auch gezoomt.
- Beim Wechsel des Reiters springt die Seite zur Reiterleiste (vorher schaute man vom Ende eines langen Reiters ins Leere).

## 0.9.0 (2026-11-30)

- **MCP-Werkzeuge für KI-Agenten:** `list_area_maps`, `get_area_map`, `find_area_units`, `create_area_map`, `save_area_region`,
  `assign_area_units`, `delete_area_region`. Namen wie im Flächen-Feld („Kreis Wesel“), mehrdeutige mit Kandidaten statt Raten;
  eine Fläche wechselt beim Zuordnen ihr Gebiet. Karten aus einer Datentabelle: Zuordnung schreibt das Feld der Einträge, auch bei
  Entwürfen (`EntryAssign::save` mit `$drafts`).

## 0.8.0 (2026-11-22)

- **Postleitzahlen offline für „In deiner Nähe“:** Eine fünfstellige Eingabe (auch „47495 Rheinberg“) findet über die mitgelieferte Tabelle
  `data/de/plz.json` (GeoNames, CC BY 4.0, rund 10.800 PLZ) den Kreis und einen Kartenpunkt – ohne Online-Geokodierung und ohne
  Gemeindedaten. PLZ über Kreisgrenzen: alle betroffenen Kreise zählen. Werkzeug `tools/kartendaten/plz.mjs` zum Aktualisieren.
- „Kreis Wesel“ bzw. „Landkreis …“ findet den Kreis auch dann, wenn die Gemeindedaten geladen sind (vorher die gleichnamige Stadt).
- Selbsttest: PLZ-Zuordnung; Tests zu Namen und Punkten gelten mit und ohne geladene Gemeindedaten.

## 0.7.3 (2026-11-22)

- **Eindeutige Flächen im Text-Feld:** Nach dem Regionswechsel schreibt die Erweiterung jede Beispiel-Fläche so, dass genau sie gemeint ist –
  den Namen, wenn kein anderer mit ihm beginnt, sonst mit Art („Landkreis Offenbach“ statt „Offenbach“, das auch Offenbach am Main trifft),
  sonst den amtlichen Schlüssel (`Blueprint::unitValue()`). Vorher blieb eine mehrdeutige Fläche ungefärbt.
- Aufgaben „Text an Ihre Organisation anpassen: …“ zu umbenannten Einträgen tragen den neuen Namen.
- Selbsttest: jede Fläche eindeutig, jede geschriebene Fläche aufgelöst und eingefärbt.

## 0.7.2 (2026-11-22)

- **Kein Ersetzen im Fließtext:** Neutrale Namen und die Namen nach dem Regionswechsel ändern nur echte Verweise – Titel und Adresse des
  Eintrags, Links auf ihn (Linktext, Adresse), Linkfelder mit Beschriftung, Werte genau gleich dem Namen (über `Core\Blueprint\References`).
  Landschaftsnamen in Sätzen bleiben stehen; die Prüfung meldet sie als „Absatz ist auf {Region} bezogen“. Ortsnamen auch aus Teilen von
  Namen („Rhein-Sieg/Bonn“ → Rhein-Sieg, Bonn, Rhein, Sieg).
- **Beschriftungen:** Texte und Lagen der Beschriftungen je Gebiet gehen bei anonymen Demoinhalten nicht mit und werden beim Regionswechsel
  gelöscht – die Standardbeschriftung greift.
- **Beispiel-Flächen verteilt:** von Nord nach Süd in Bändern über das Land, je Gebiet nahe der Bandmitte und möglichst nicht angrenzend an
  andere Gebiete – passend zu den Namen Nord/Mitte/Süd (`Blueprint::spread()`).
- Selbsttest: Fließtext bleibt, Link wird umbenannt, Beschriftungen gelöscht, Flächen verteilt.

## 0.7.1 (2026-11-22)

- **Karten aus einer Datentabelle in Website-Vorlagen:** Nach dem Regionswechsel bekommt das gebundene Feld der Einträge (z. B. „Gebiet“ der
  Regionalgruppen) genau die Beispiel-Kreise des neuen Landes – die Kreise der Quell-Region fallen weg, die Karte zeigt die Flächen. Vorher
  blieben die alten Werte stehen und die Karte leer.
- **Neutrale Namen:** Beim Export heißen Einträge, die an Flächen hängen, nach ihrer Lage („Regionalgruppe Nord/Mitte/Süd“, eigene Gebiete
  „Gebiet Nord …“) – auch in Texten und Rollen; nach dem Regionswechsel heißen Demo-Einträge nach ihrem ersten Beispiel-Kreis
  („Regionalgruppe Darmstadt“, Titel, Adresse, Nennungen in Eintrag und Seiten).
- **Ortsnamen der Quell-Region** für die Prüfung der Texte (Filter `blueprint.areas` des Cores): Kreise und kreisfreie Städte des Ausschnitts
  und die Namen der Gebiete; Felder mit Flächen werden nicht geprüft.
- Selbsttest für Karten aus einer Datentabelle (Ortsnamen, neutrale Namen, Feld ersetzt, Umbenennen, Karte zeigt Flächen).

## 0.7.0 (2026-11-22)

- **Website-Vorlagen des Cores** (`Core\Blueprint`, Filter `blueprint.*`): Karten und Gebiete gehen mit einer Vorlage mit (ohne
  Ansprechpersonen und Bilder) und behalten ihre IDs, damit Blöcke „Gebietskarte“ weiter passen.
- **Gebiet der neuen Website:** Wählt sie in der Schnelleinrichtung ihr Land (z. B. Hessen bzw. Schlüssel `06`), zeigt jede Karte mit Kreisen
  oder Gemeinden das neue Land; die Beispiel-Gebiete bekommen je zwei Kreise, der Rest bleibt grau. Je Karte entsteht eine Aufgabe
  „Gebiete zuordnen“ mit Link auf die Karte. Platzhalter der Vorlage in Titeln, Namen und Infotexten werden gefüllt.
- **Region der Quelle:** Der Ausschnitt der Karte meldet dem Export das Land der Quelle – so werden „NRW“ und „Nordrhein-Westfalen“ in Texten
  zu Platzhaltern.
- Selbsttest „Website-Vorlagen“ (Export, Quelle, Regionswechsel, Platzhalter, Aufgabe).

## 0.6.0 (2026-11-22)

- **Mitte eines Gebiets als Kartenpunkt** (Filter `data.nearby_point` des Cores): Einträge ohne Kartenfeld, die Gebiet einer Karte mit
  Datentabelle sind (z. B. Regionalgruppen), bekommen die Mitte ihrer Flächen. „Zuständige zuerst, dann im Umkreis“ zeigt damit nach der
  zuständigen auch die benachbarten Gruppen; Termine und Kontakte ohne eigenen Ort erben den Punkt über ihre Verknüpfung (Core).
- **Gemeindedaten für „In deiner Nähe“:** Der Editor einer Karte mit Datentabelle weist darauf hin, wenn für Orte unterhalb der Kreisebene
  (z. B. Gevelsberg) die Gemeindedaten der Länder im Ausschnitt fehlen – mit Knopf „Gemeindedaten laden“. Kurzform auf der Kommandozeile:
  `gebietskarten:data gemeinden --land=05` (wie `gebietskarten:daten --land=05`).
- `Nearby::pointOf()`; Selbsttest für zuständige Gebiete und die Mitte eines Gebiets.

## 0.5.0 (2026-11-22)

- **„In deiner Nähe“ des Cores** (Filter `data.nearby`, Core-Stufe „Netzwerk“): Besucher geben einen Ort ein, die Erweiterung findet die
  Fläche ohne Anfragen an Dritte – Gemeinde (wenn nachgeladen), Kreis oder Land, auch „Kreis Wesel“ oder den amtlichen Schlüssel – bzw. bei
  einem Kartenpunkt (PLZ über die Geokodierung des Cores) die Fläche, in der er liegt. Sie liefert den Beschriftungspunkt als Kartenpunkt und
  alle Gebiete von Karten mit Datentabelle, die die Fläche enthalten (Gemeinde → Kreis → Gebiet) – als Einträge „tabelle:id“ und mit dem Feld
  „Website“ die zuständige Website. So zeigt der Core zuerst Termine und Ansprechpersonen der Regionalgruppe bzw. beim Verband die
  Ansprechpartner des zuständigen Landesvereins. Feld „Website“: Schlüssel oder Host der Website.
- `Nearby::byName()`, `byPoint()`, `regionsFor()`, `siteKey()`; Selbsttest „In deiner Nähe“ in `gebietskarten:selftest`.
- Braucht für die Anbindung Core mit `Core\Data\Nearby` (ältere Core-Versionen: Filter wird nicht angemeldet).

## 0.4.0 (2026-11-22)

- **Abschnitt „Darstellung“ im Karteneditor:** Die Redaktion stellt das Aussehen je Karte selbst ein; die Vorschau zeigt jede Änderung sofort
  (Entwurf, hell/dunkel) – den Hover-Effekt beim Überfahren mit der Maus. Gespeichert mit „Darstellung speichern“ (Route `POST …/{id}/darstellung`).
  Schriftgröße, Stil und Großbuchstaben der Beschriftungen sind von „Einstellungen der Karte“ hierher umgezogen. Kits liefern nur Standardwerte (`--gk-*`).
- **Hover- und Fokus-Effekt:** *keiner* (Standard), *dezent* (übrige Gebiete treten zurück, nur CSS mit `:has()`) oder *animiert*: Das Gebiet hebt sich
  weich federnd (`cubic-bezier(.34, 1.56, .64, 1)`, Faktor `--gk-lift` 1,05 um den Pol der Unzugänglichkeit) mit mitwachsendem Schatten hervor, samt inneren
  Grenzen (Kopie in einer Ebene über den Flächen und unter den Beschriftungen) – der Name geht mit. Tastaturfokus wie Hover (mit Fokusrand), auf
  Touch-Geräten keine Hover-Animation, bei `prefers-reduced-motion` keine Bewegung, nur ein ruhiger Schatten. Nur Klassen und CSSOM, keine `style`-Attribute.
- **Schatten unter der Karte** an/aus, im Dunkeln kräftiger (erzeugte Datei unter der Dunkel-Regel des Kits).
- **Beschriftungsstil „Pill“:** *Pill hell* (Fläche und Schrift des Kits, feiner Rand) und *Pill dunkel* (Akzent dunkel, helle Schrift) – je Karte und je
  Gebiet; abgerundetes Rechteck hinter dem Text (einzeilig `rx` = Höhe/2, mehrzeilig 0,6 em), Maße aus der Textschätzung plus Innenabstand – auch für
  Platzprüfung, Größe „automatisch“ und Hinweislinie. Kontrastprüfung und Hinweise wie bei den anderen Stilen. Auf dem Telefon skaliert die Pill als Ganzes.
  **Schatten der Pills** an/aus (`--gk-pill-shadow`), wächst beim Anheben mit.
- **Automatische Farben: „Töne der Akzentfarbe“** als Alternative zur Palette – sechs Abstufungen der Akzentfarbe des Kits (hell und dunkel passend),
  Nachbargebiete verschieden (Graphfärbung über die Topologie). Töne, auf denen weder helle noch dunkle Schrift 4,5:1 erreicht, werden leicht angepasst.
  Für Karten ohne Farbfeld (z. B. Datentabellen).
- **Bestandskarten unverändert:** Standard „keiner“, ohne Schatten, Palette wie bisher – Ausgabe Zeichen für Zeichen gleich (geprüft an sechs Karten,
  Pixelvergleich Desktop/Telefon, hell/dunkel).
- Selbsttest erweitert (141 Prüfungen), Handbuch, Entwicklerhandbuch, englische Texte.

## 0.3.0 (2026-11-22)

- **Beschriftungen im Karteneditor:** neuer Abschnitt „Beschriftungen“ mit der Karte wie auf der Website (hell/dunkel). Je Gebiet: zeigen/ausblenden
  (auch einzelne Gebiete bei ausgeschalteten Namen), eigener Text (Kurzname, Zeilenumbruch, höchstens 3 Zeilen), Lage per Ziehen (Maus, Stift, Finger)
  oder Pfeiltasten (Umschalt = 10er-Schritte), „Lage zurücksetzen“, **Hinweislinie** mit eigenem, verschiebbarem Ankerpunkt für kleine Gebiete.
  Jede Änderung zeichnet die Karte sofort neu (Entwurf), gespeichert wird mit „Beschriftungen speichern“.
- **Gestaltung je Karte und je Gebiet:** Schriftgröße S/M/L oder automatisch nach Fläche (größte, die ganz ins Gebiet passt), Stil „automatisch
  hell/dunkel“ (bessere Schriftfarbe zur Gebietsfarbe, hell und im Dunkeln getrennt), „Schrift des Kits mit Kontrastrand“ (bisher), dunkel, hell,
  Etikett mit Hintergrund; Großbuchstaben. **Kontrastprüfung** hell/dunkel mit Warnung unter 4,5:1 und Hinweis, wenn der Text nicht ins Gebiet passt.
- **Automatische Lage:** Pol der Unzugänglichkeit (Mitte der größten freien Fläche, polylabel) statt Schwerpunkt-Näherung. **Bestandskarten bleiben
  unverändert** (Optionen ohne `label_mode` → bisherige Lage, Größe M, Schrift des Kits; Ausgabe Zeichen für Zeichen wie 0.2.1, Pixelvergleich
  Desktop/Telefon, hell/dunkel); der Knopf „Automatisch neu setzen“ stellt eine Karte bewusst auf die neue Lage um.
- **Telefon-Regel** (Karten mit neuer Lage): unter 36rem Kartenbreite Schrift 1,6-fach im Kartenmaß, sonst nächstkleinere Größe, ohne Platz (und mit
  Hinweislinie) ausgeblendet – per Container-Abfrage, ohne Skript.
- **Datentabellen:** Lage und Gestaltung je Eintrag in der Karte (Kartenmetadaten); Text optional aus einem Feld der Einträge (Bindung „Beschriftung in
  der Karte“, Text oder Textfeld) – im Editor änderbar, geschrieben mit `Entries::save()` (Rechte, Version mit Notiz, Protokoll, Status bleibt).
- Ausgabe weiter reines SVG ohne `style`-Attribute und Skripte (Klassen, `tspan`, Etikett als SVG-Filter mit Farbe per CSS, Dunkel-Ton in der erzeugten
  Datei `farben-….css`); SVG-Export übernimmt Lage, Text, Größe und Ton (Namen nur noch, wenn sie auch auf der Website erscheinen).
- Neue Spalte `gebietskarten_maps.labels` (`php bin/console migrate --all`), Route `POST …/{id}/beschriftung` und `…/beschriftung/automatisch`.
- Selbsttest erweitert (114 Prüfungen), Handbuch, Entwicklerhandbuch, englische Texte.

## 0.2.1 (2026-11-21)

- **Automatische Farben ohne Grau, Nachbarn verschieden:** Die automatische Palette vergibt kein Grau mehr (sah aus wie „nicht zugeordnet“;
  von Hand weiter wählbar) und ist um Indigo, Weinrot, Oliv und Grasgrün erweitert (`p9`–`p12`, elf automatische Farben). Gebiete mit
  gemeinsamer Grenze bekommen verschiedene Farben (Graphfärbung über die Bögen der verschmolzenen Gebiete, `Colors::assign()`,
  `Render::neighbors()`); wiederholt wird erst, wenn alle Farben vergeben sind. Bis sieben Gebiete bleiben die Farben wie bisher.
- **Palette lesbar hell und dunkel:** Blau, Indigo und Weinrot hell stärker aufgehellt; im Dunkeln setzt die erzeugte Datei `farben-….css`
  je Palettenfarbe einen Wert, auf dem die Beschriftung mindestens 4,5:1 erreicht (bisher nur bei eigenen Farben). Die Vorschau „Dunkel“
  der Verwaltung und die Kontrastanzeige im Formular zeigen dieselben Werte.
- Selbsttest erweitert (Palette, Nachbarn bei 11 und 16 Gebieten, Kontrast, Dunkel-Regeln).

## 0.2.0 (2026-11-21)

- **Zuordnung per Klick auch bei Karten aus einer Datentabelle:** Klick auf die Fläche bzw. die Liste (Tastatur) schreibt das Feld mit den
  Flächen in die Einträge – über `Core\Data\Entries::save()` (Prüfung, Bearbeitungssperre, Version mit Notiz, Aktionsprotokoll, Seiten-Cache),
  Rechte wie beim Bearbeiten (`data.edit` je Tabelle, `EntryEdit::reason()`: veröffentlicht nur mit `data.publish`, fremde Einträge geteilter
  Tabellen und externe Quellen nie), Status bleibt. Gesperrte Einträge sind markiert, ihre Flächen unveränderbar. Felder: Mehrfachauswahl,
  Text, Textfeld; Schreibweise wie in der Tabelle (Namen oder Schlüssel), Werte außerhalb der Karte bleiben (`EntryAssign`).
- **Gebiete sortieren** per Ziehen, Pfeil-Knöpfen oder `Alt`+`↑/↓` (Route `…/reihenfolge`, Ansage per Live-Region); Liste, Legende und
  automatische Palettenfarben folgen sofort.
- **Eigene Farben mit Dunkel-Variante:** optionales Feld „Eigene Farbe im Dunkeln“ (Spalte `color_dark`, Bindung `color_dark`), sonst
  automatisch abgeleitet, sodass die Beschriftung im Dunkeln mindestens 4,5:1 erreicht. Kontrast hell/dunkel mit Hinweis im Formular.
  Ausgabe ohne Inline-Stile: Dunkel-Regel als erzeugte Datei im Medienordner unter der Dunkel-Regel des Kits (`design.dark`).
- **Vorschau näher am Kit:** `Preview::kit()` löst die Farben wie die Website auf – Stylesheet des Kits (Kit-Vertrag `--kit-*`, Dunkel-Regel)
  plus Design-Werte der Website (`Core\Design::css()`), `var()`, `color-mix()`, `light-dark()`. Hinweis, wenn der Dunkelmodus der Website aus ist.
- **Quellenvermerk überall gleich** nach den BKG-Bedingungen: „Kartengrundlage: © BKG (Jahr) dl-de/by-2-0, Datenquellen, vereinfacht“ (Web mit
  Links) bzw. mit Adressen (Mediathek, SVG-Export, Grafik-Editor: zweizeilig plus `<desc>`, übersteht die SVG-Bereinigung). Auch auf
  „Kartendaten“. Ältere Exporte mit „© GeoBasis-DE / BKG“ bitte neu exportieren.
- Selbsttest erweitert (76 Prüfungen), Handbuch, Entwicklerhandbuch, englische Texte.

## 0.1.0 (2026-11-21)

Erste Fassung.

- **Kartengrundlage Deutschland** aus BKG VG250 (Stand 01.01.2026, dl-de/by-2-0): Bundesländer und Kreise im Paket, Gemeinden je Land
  zum Nachladen (`gebietskarten:daten`, Knopf unter Gebietskarten → Kartendaten; SHA-256-Prüfung, Ablage unter `storage/gebietskarten/`).
  Aufbereitung mit `tools/kartendaten/build.mjs` (mapshaper, topologieerhaltend vereinfacht, eine Topologie für alle Gemeinden).
- **Verschmelzen ohne Lücken** über gemeinsame Bögen (`Topo::merge`), auch über Landesgrenzen; Vereinfachen je Bogen nach dem Projizieren;
  Zwischenspeicher je Karte und Zuordnung.
- **Datenmodell** (`Core\Db\Table`): Karten (Grundlage, Ebene, Ausschnitt, Darstellung) und Gebiete (Name, Farbe, Link, Infotext, Bild,
  Kontakt, Flächen). Jede Fläche gehört höchstens zu einem Gebiet.
- **Datentabellen-Bindung:** ein Eintrag = ein Gebiet, Flächen als Namen oder amtliche Schlüssel; Name, Farbe, Link, Text, Bild, Kontakt
  und Website aus Feldern; geteilte Tabellen im Netzwerk („Gebiet dieser Website“).
- **Verwaltung** „Gebietskarten“: Karte anlegen, Gebiete per Klick auf die Karte oder per Liste mit Suche (Tastatur), Angaben je Gebiet
  (Linkauswahl, Mediathek, Rich-Text), Vorschau hell/dunkel, Kartendaten, Hinweise zu fehlenden Daten und nicht passenden Angaben.
- **Block „Gebietskarte“:** Übersicht, ein Gebiet, Gebiet dieser Seite oder Website; Klick: Link, Info-Fenster oder nichts; Liste der
  Gebiete; Quellenvermerk mit Links (BKG, Lizenz, Datenquellen) und Veränderungshinweis. Keine `style`-Attribute, keine Inline-Skripte,
  Farben über den Kit-Vertrag (`--kit-*`) bzw. das SVG-Attribut `fill`; Skript nur beim Info-Fenster (unter 2 KB).
- **Als Grafik weiterbearbeiten:** bereinigtes SVG in die Mediathek, mit dem Paket `grafik` direkt in den Grafik-Editor.
- Handbuch, Entwicklerhandbuch, englische Texte (Verwaltung und Website), Selbsttest `gebietskarten:selftest`.
