# Allgemeine Performance-Verträge

## Native Auslieferung

Skye verwendet native WordPress-Enqueues mit Inhaltsnamen. Core bleibt für Abhängigkeiten, Inline-Daten und Skriptstrategien zuständig. Das Theme kopiert weder jQuery noch sonstige Core-JavaScript-Dateien in jede HTML-Antwort; sein eigener Drawer-/Menu-Einstieg hat keine jQuery-Abhängigkeit. Blockinhalte behalten benötigte Frontend-Assets, obwohl der Editor klassisch ist. Übersetzungen, XML-RPC und Customizer erhalten ihre nativen Betreiberverträge.

`Rocketsky\Skye\Assets\asset_uri()` liefert die endgültige Ausgabe-URL. Der optionale Filter `skye_public_asset_url` darf nur eine HTTP(S)-URL ohne Zugangsdaten liefern und wirkt ausschliesslich auf eigene Buildassets. Metadaten und kanonische Attachment-URLs bleiben unverändert. Ein CDN ist keine Voraussetzung. Child-Themes verwenden ihr eigenes vollständiges Manifest oder den kompletten Parent-Build; fremde Manifestdateien werden nicht mit Parent-Dateien gemischt.

### Lokale Skripte bündeln

Prüfe bei einer ausdrücklich [konfigurierten Bündelung](website-delivery.md#geprüfte-statische-scripts)
die unveränderten Einzeldateien und das Bündel im Browser. Vergleiche die
tatsächlich ausgegebenen Script-Tags, die Reihenfolge der Initialisierung und
die Konsolen- und Netzwerkfehler. Ein gemeinsames Script verändert den Bezug
von `document.currentScript`. Prüfe, ob die Dateien ihre eigenen Tags, einen
eigenen Gültigkeitsbereich, Direktiven wie `'use strict'` oder relativ zum
Script geladene Chunks und Ressourcen voraussetzen. In diesen Fällen bleiben
die Einzeldateien im Einsatz.

Prüfe die tatsächliche Nutzung nativer Inline-Daten und ihre Ausführungszeit.
Wiederhole den Lauf mit einer abweichenden Registrierung oder einer veränderten
Quelldatei. Für beide Fälle muss WordPress die Einzeldateien ausgeben.
[Native Script-Ausgabe](https://developer.wordpress.org/reference/classes/wp_scripts/do_item/) ·
[Strict Mode](https://tc39.es/ecma262/#sec-strict-mode-code) ·
[`currentScript`](https://html.spec.whatwg.org/multipage/dom.html#dom-document-currentscript).

### Zeitmessung und Skriptausgabe

Ein zusätzlicher Zeitmesser an einem vom Bündler geprüften Hook kann die
Liste der Callbacks ändern. Skye liefert dann unter Umständen die
Einzeldateien aus. Vergleiche deshalb jede instrumentierte Antwort mit
einer regulären Antwort derselben Route und desselben Stands bei gleichem
Cachezustand. Erfasse die tatsächlich ausgegebenen Skripte in ihrer
Reihenfolge samt URLs, Ladeattributen und Dateinamen mit Inhaltshash.
Weicht die Ausgabe ab, verwirf die Messung für den Vergleich der
Auslieferungspfade.

Miss bei solchen Schutzprüfungen nur an den umgebenden öffentlichen
Aktionen. Beispielsweise können zwei Zeitmarken die WordPress-Aktion
`wp_print_footer_scripts` vor und nach der eigentlichen Skriptausgabe
einfassen. Die gemessene Zeit gehört zum gesamten Abschnitt zwischen
den Marken, einschliesslich aller dort ausgeführten Callbacks.
[Öffentliche WordPress-Footer-Aktion](https://developer.wordpress.org/reference/hooks/wp_print_footer_scripts/).

## Mobile und Critical CSS

Der normale Build erzeugt die vollständige CSS-Datei und einen Mobile-Peer. Er entfernt nur einfache `min-width`- beziehungsweise Bootstrap-6-`width >= Npx`-Bedingungen, die unter dem gemeinsamen Breakpoint nachweislich falsch sind. Unbedingte `@layer`-Hüllen sind zulässig; fremde Einheiten, Mischbedingungen, Supports-/Container-Kontexte und unbekannte Syntax bleiben erhalten. Native komplementäre Media-Bedingungen erlauben auch einen späteren Viewportwechsel. Build und Runtime lesen denselben Breakpoint.

Critical CSS wird aus denselben vollständigen Quellen abgeleitet. Die eigenen PHP-Quellen liefern literal belegte Klassen. Dynamische Zustände und Klassenfamilien stehen im Manifest. Sobald ein Selektor einer Liste im ersten Viewport vorkommen kann, bleibt die ganze Liste erhalten. So behalten verschachtelte Regeln mit `&` ihre Spezifität. Benannte `@layer`-Blöcke legen auch leer die Reihenfolge fest. Die Abdeckung des ersten Viewports wird pro Projekt geprüft. [Spezifität verschachtelter Selektoren](https://www.w3.org/TR/css-nesting-1/#specificity) · [Reihenfolge der CSS-Layer](https://www.w3.org/TR/css-cascade-5/#layer-order).

Der Standardpfad lädt deshalb vollständige normale Styles. Ein Projekt aktiviert progressive Auslieferung erst mit einem tatsächlich geprüften ersten Viewport:

```php
add_filter( 'skye_critical_layout', 'project_verified_layout', 10, 2 );
```

Die Projektfunktion liefert nur für seine geprüfte Route ein Array mit dem exakten generierten `id`, `build_hash` und `first_viewport => true`; sonst `false`. Der Build-Hash bindet die konfigurierten Shell-/Header-/Navigations-/Pageheader-Quellen einschliesslich der tatsächlich verwendeten Präsentations-, Komponenten-, Routing- und Titelhelfer sowie die vollständige CSS-Ausgabe. Er bestätigt keine beliebigen Views, Projekterweiterungen oder Inhalte; deren ersten Viewport muss das Projekt prüfen und relevante eigene Quellen in `source_paths` ergänzen. Kopieren eines Rückgabearrays ersetzt keine Geometrie-/Inhalts-/Zustandsprüfung. `skye_progressive_styles` kann den Pfad zusätzlich requestbezogen verweigern. Authentifizierte, geschützte, Admin-, API-, Vorschau- und Schreibkontexte behalten normale Ausgabe. Child-Theme-Änderungen brauchen einen eigenen Build und eine eigene Abnahme.

Nur die tatsächlichen eigenen unveränderten nativen Styles werden optimiert. Das komplette Stylesheet bleibt erhalten, der Mobile-Handle wird dabei zum nativen Alias, um keinen zweiten CSS-Abruf auszulösen. Unerwartete Registrierung, Metadaten, Abhängigkeiten, Inline-Daten oder späteres Opt-out behalten den ursprünglichen Pfad. Die Critical-Datei ist auf 96 KiB begrenzt; das ist ein Sicherheits-/Leistungsbudget für die umfangreichen V6-Root-Tokens, kein Zielwert. Der kleine Loader aktiviert Original-Links in ihrer Reihenfolge, ohne Layoutmessung im Head. No-JS erhält ein echtes Stylesheet. Fehler und spätere Styles werden begrenzt behandelt.

### CSS beim ersten und erneuten Aufruf

Vergleiche bei Änderungen an der CSS-Auslieferung zwei Abläufe pro Variante.
Öffne die Zielseite zuerst in einem frischen Browserkontext mit leerem
Browsercache. Navigiere danach im selben Kontext über den üblichen Seitenweg
erneut zur Zielseite. Lass den Browsercache dabei aktiv. Playwright-Routing
schaltet ihn ab. Halte den Zustand von Seiten-Cache und CDN, Browser,
Ansichtsbreite, Netzprofil und Seiteninhalt zwischen den Varianten gleich.
Protokolliere für beide Aufrufe, welche CSS-Dateien aus dem Browsercache kommen
und welche der Browser revalidiert. Erfasse die übertragenen Bytes für HTML und
CSS. Eingebettetes CSS zählt zum HTML-Transfer.

Um eine [vollständige Einbettung](website-delivery.md#vollständige-stylesheets-einbetten)
zu beurteilen, ändere nur die Auslieferung eines Handles. Verwende dieselbe
Quelldatei mit identischem Inhaltshash. Vergleiche den nativen Link mit
dem eingebetteten Style und prüfe dabei Medienbedingung, Reihenfolge und
aufgelöste Schrift- und Bildadressen. Ein früherer Filter kann bewirken,
dass Skye in beiden Varianten den Link erhält.

Wiederhole den Vergleich in wechselnder Reihenfolge. Halte pro Aufruf
[First Contentful Paint](https://developer.chrome.com/docs/lighthouse/performance/first-contentful-paint),
[Largest Contentful Paint](https://developer.chrome.com/docs/lighthouse/performance/lighthouse-largest-contentful-paint)
mit dem jeweiligen Element und [Speed Index](https://developer.chrome.com/docs/lighthouse/performance/speed-index)
zusammen mit der Netzwerkspur fest. Auch mit einer Anfrage weniger kann
der erste sichtbare Inhalt später erscheinen. Prüfe beim
[Formular](forms-native-contracts.md#erste-formularausgabe-und-css) die
erste Darstellung, abhängige Felder, Validierungsfehler und die Korrektur.
Behalte den nativen Link, wenn der Vergleich für die Route keinen
verlässlichen Vorteil der Einbettung zeigt.
[HTTP-Cache](https://developer.mozilla.org/en-US/docs/Web/HTTP/Guides/Caching) ·
[Playwright-Routing](https://playwright.dev/docs/api/class-browsercontext#browser-context-route).

### Gemeinsame Komponenten in Teil-Stylesheets

Wenn ein Projekt CSS nach Seitentypen aufteilt oder die vollständige Ausgabe
verzögert, prüfe jede betroffene Route mit der dort tatsächlich geladenen
CSS-Variante. Bei einem absolut positionierten Symbol kontrolliere die Regeln
für das Symbol und sein Bezugselement. Für ein HTML-Element lassen sich
`offsetParent` und die Rechtecke beider Elemente vergleichen. Prüfe bei
Critical CSS auch den Zustand, während das vollständige Stylesheet noch
aussteht. Ein Test der Dokumentbreite kann trotz falsch positioniertem Symbol
bestehen. [CSSOM View zu `offsetParent`](https://drafts.csswg.org/cssom-view/#dom-htmlelement-offsetparent).

Öffne eine vorhandene Grossansicht mit Enter vom fokussierten Auslöser aus.
Schliesse sie mit Escape und kontrolliere, ob der Fokus zum selben Auslöser
zurückkehrt.

## Formulare

`Performance` spiegelt Gravity Forms' tatsächlich aktive Defer-Entscheidung für überprüfte Handles in WordPress-Metadaten. Core darf Abhängigkeiten weiterhin blockierend ausgeben, wenn Inline-Code oder andere Verbraucher dies verlangen. Unbekannte Provider bleiben nativ. Ein nachweislich leeres lokales Provider-Stylesheet kann als quellloser Alias seine Abhängigkeiten und Inline-Regeln behalten; geänderte Dateien/URLs/Attribute behalten den normalen Abruf.

PHP-gerenderte Formulare müssen vor dem Head über Gravity Forms angemeldet werden. Der Filter `skye_form_assets` kann kleine vorbereitete Beschreibungen `array( array( 'id' => 3, 'ajax' => false ) )` liefern. Skye ruft dafür die native Providerfunktion auf, dedupliziert identische Angaben und erfindet weder ACF-Layoutnamen noch neue Datenbankabfragen.

Ab 3.3 behalten zusätzliche native Formular-/Script-Produzenten die vollständige normale Auslieferung. Die Klassenadapter verändern keine Honeypot- oder begleitenden Sicherheitsfelder; [Rendergrenzen und getrennte WEBFORM-Abnahme](forms-native-contracts.md) beschreiben den tatsächlichen Umfang. Provider-Sicherheitsprüfungen werden für die Auslieferung weder abgeschaltet noch nachgebaut.

Progressive Formularinitialisierung gilt zusätzlich nur für den überprüften nativen Text-/E-Mail-Einzelfeldvertrag ohne unbekannte Add-ons, dynamische Layouts oder eigene Initialisierer. Der ursprüngliche Providerkörper, Aufrufkontext und die Argumente bleiben unverändert und werden pro Aufruf genau einmal freigegeben. Unbekannte Formulare behalten normale Styles und native Initialisierung. `FormControls` ergänzt nur Klassen an tatsächlichen Provider-/Kommentar-/Sucheingaben über die WordPress-HTML-API; Werte, Nonces, Reihenfolge und Accessibilityattribute werden nicht rekonstruiert.

### Formulargeometrie und verzögert geladene Bilder

Hat ein bedingtes Formular bis zur Initialisierung vorübergehend keine Höhe,
können darunterliegende Bilder bereits vor dem ersten Scrollen in die
Ladedistanz des Browsers rücken. Prüfe dieselbe Route mit frischen
Browserkontexten, gleichem Seitenstand, Viewport, DPR und Netzprofil. Beginne ohne
Scrollen und halte die Formularinitialisierung für einen Vergleichslauf
zurück. Erfasse getrennt:

- Höhe des Formularbereichs und Position der nachfolgenden Bilder vor und
  nach der Initialisierung.
- Tatsächliche Bildabrufe und übertragene Bildbytes bis zum ersten Scrollen.
- Auswahl der responsiven Bilddatei, erfolgreiche Dekodierung und sichtbare
  Darstellung, nachdem die Bilder durch normales Scrollen erreicht wurden.

Halte den mobilen Lighthouse-Lauf separat fest. Die Gesamtzahl der Anfragen
kann gleich bleiben, obwohl der Browser einzelne Bilder später lädt.
Erfasse zum eingestellten Netzprofil auch die vom Browser gemeldete
effektive Verbindungsklasse, sofern verfügbar. Chrome kann bei gleicher
Bildposition unter 3G früher laden als unter 4G. Vergleiche bei unterschiedlichen
Abrufen zuerst die tatsächliche Geometrie und die Verbindungsklasse.
[Natives Lazy Loading für Bilder](https://web.dev/articles/browser-level-image-lazy-loading).

Falls eine Platzreserve messbar hilft, begrenze sie auf den Aufbau der
betroffenen Komponente und ihre geprüften Ansichtsbreiten. Sie endet bei
fertiger Initialisierung und läuft auch bei ausbleibendem Skript selbstständig
ab. Prüfe langsame und blockierte Skripte, deaktiviertes JavaScript und
reduzierte Bewegung. Rufe die tatsächliche Formularsprungmarke und eine
Sprungmarke darunter direkt auf. Prüfe, ob das Ziel nach Freigabe oder Ablauf
der Reserve sichtbar und erreichbar bleibt.

## Suche mit JavaScript

Liefere das native Suchformular im HTML aus. Wenn eine später geladene
JavaScript-Erweiterung zusätzlichen Platz im Seitenfluss braucht, reserviere
diesen bei aktivem JavaScript ab dem ersten Rendern. Richte die Reserve an den
tatsächlichen Abmessungen bei der jeweiligen Ansichtsbreite aus. Das native
Formular bleibt während des Ladens und bei einem Skriptfehler bedienbar.

Verzögere auf Stage das tatsächliche Suchskript bei schmaler und breiter Ansicht.
Prüfe im Browser-Performance-Profil, ob sich benachbarte Elemente bei der
Initialisierung verschieben. Gib einen Suchbegriff per Tastatur ein, sende das
Formular ab und prüfe die Resultate. Wiederhole die Suche mit abgeschaltetem
JavaScript und mit blockiertem Suchskript.
[Platz für nachgeladene Elemente](https://web.dev/articles/optimize-cls) ·
[Layout-Verschiebungen in Chrome DevTools](https://developer.chrome.com/docs/performance/insights/cls-culprit).

## Gestreamtes HTML

Bei einem absolut positionierten Slider im ersten sichtbaren Bereich muss
der Inhalt im normalen Seitenfluss oder eine früh verfügbare Grössenregel
die Höhe bereits beim ersten Rendern festlegen. Prüfe bei stockender
HTML-Auslieferung, ob der Bereich mit dem höhengebenden Inhalt vor dem Bild
stabil bleibt. Der eigentliche Text und das erste Motiv sollen auch ohne
Slider-JavaScript sichtbar sein.

Liefere auf einer isolierten Testinstanz dieselbe Projektseite abschnittsweise
aus. Halte die Antwort nach dem ersten Abschnitt offen, bis der Browser diesen
sichtbar gerendert hat. Vergleiche bei schmaler und breiter Ansicht die Positionen
des Inhalts und des Sliders vor und nach Eintreffen des restlichen HTML. Prüfe
die Geometrie auch nach dem Laden des Bildes und nach der Slider-Initialisierung.
Halte Motive, Styles und responsive Vorladung beim Vergleich der
Markup-Reihenfolgen gleich. Prüfe die Lese- und Fokusreihenfolge und vergleiche
[Preload, `currentSrc` und Bildabrufe](responsive-image-preloads.md#redaktionelle-abnahme)
und halte die betroffenen Elemente im Browser-Performance-Profil fest.
Wiederhole den Lauf ohne JavaScript.
[Schrittweiser Seitenaufbau](https://web.dev/learn/performance/understanding-the-critical-path) ·
[Platz für nachgeladene Inhalte](https://web.dev/articles/optimize-cls).

### Navigation in gestreamtem HTML

Halte die HTML-Antwort an mehreren Stellen der Navigation an. Warte pro
Schnitt, bis der Browser die bereits gelieferten Elemente sichtbar
gerendert hat. Miss einen Schnitt innerhalb der Menüpunkte separat.
Prüfe danach, wie einzeln eintreffende Symbole und Handlungslinks die
Anordnung verändern. Vergleiche pro Schnitt die Positionen der bereits
sichtbaren Elemente mit der vollständigen Ausgabe. Prüfe dort auch die
Lese- und Fokusreihenfolge.

Wenn ein späteres Bedienelement eine bekannte Breite hat, kann das
CSS-Raster seinen Platz früh reservieren. Die Spalten für Beschriftungen
sollen mit den tatsächlichen Texten wachsen und bei Bedarf umbrechen.
Prüfe, ob die reservierte Breite bei langen Beschriftungen und schmaler
Ansicht weiterhin passt.

## SVG-Animationen

Miss bei CSS-Transforms auf SVG-Gruppen oder -Pfaden zusätzlich zu CLS die
Layout-Neuberechnungen pro Frame. Vergleiche dieselbe Bewegungssequenz im
Browser-Performance-Profil bei gleicher Ansichtsbreite, Browser- und
CPU-Konfiguration. Erfasse Render- und Paint-Aufwand getrennt. Auch eine
Animation ohne sichtbare Layout-Verschiebung kann pro Frame Layoutarbeit
auslösen.

Wenn sich wiederholt Layoutarbeit auf die Transformation zurückführen lässt,
prüfe die Bewegung auf einer eigenen äusseren SVG-Fläche. Rechne den Drehpunkt
und den Bewegungsweg vom ursprünglichen SVG-Koordinatensystem in das neue
Bezugssystem um. Vergleiche Startposition, Zwischenstände und Endposition bei
schmaler und breiter Darstellung. Prüfe Beschnitt und reduzierte Bewegung im
gleichen Ablauf.
[SVG-Bezugssystem für Transformationen](https://developer.mozilla.org/en-US/docs/Web/CSS/transform-box) ·
[Layoutarbeit in Browser-Aufzeichnungen](https://web.dev/articles/avoid-large-complex-layouts-and-layout-thrashing).

### Layout und Rasterung am Animationsende

Vergleiche im Chrome-Trace den Zeitpunkt des Animationsendes mit den
unmittelbar folgenden Layout-Ereignissen. Wiederhole die gleiche Sequenz
mit gleichem Viewport, gleicher Pixeldichte und denselben Browser- und
CPU-Einstellungen. Vergleiche Aufnahmen kurz vor und nach dem Ende auch in
den anderen unterstützten Browsern. Ein Bild kann sich anders rastern,
obwohl sich seine gemessenen Abmessungen nicht ändern.

Wenn die Transformation am Ende neutral ist und anschliessend auf
`none` zurückfällt, prüfe als Gegenprobe den neutralen Wert derselben
CSS-Eigenschaft am betroffenen Element. Beschränke ihn auf den geprüften
Zustand ohne Bewegungsreduktion. Auch eine neutrale Transformation kann
einen Stapelkontext und ein Bezugselement für positionierte Kinder
erzeugen. Prüfe deshalb Fokus, Überlagerungen, positionierte Kinder und
die sichtbaren Zwischenstände je Element. Wiederhole den Ablauf mit
reduzierter Bewegung.
[CSS-Transformationen und Bezugselemente](https://www.w3.org/TR/css-transforms-1/#transform-rendering).

Halte die beobachteten Layout-Ereignisse und die sichtbare Rasterung
getrennt fest. Eine Änderung am Speed Index braucht einen eigenen
Lighthouse-Vergleich unter gleichem Messprofil.
[Lighthouse Speed Index](https://developer.chrome.com/docs/lighthouse/performance/speed-index).

## Icons, Fonts und Preloads

Der Build darf Free-Glyphen aus der installierten Originalbibliothek anhand ausdrücklich erlaubter Schlüssel übernehmen. `Icons::render( 'solid/arrow-right' )` rendert das geprüfte Modell über eine Komponente; beliebiges SVG oder Pro-Glyphen gehören nicht zu diesem Vertrag. Unbekannte Glyphen verwenden den vollständigen Font-Awesome-Pfad. Ohne einen projektweit geprüften `skye_icon_subset_complete`-Opt-in bleibt die vollständige CSS-Ausgabe aktiv. Gespeicherte/dynamische oder fremde Iconquellen sind keine statisch bewiesene Teilmenge.

Font-Preloads kommen ausschliesslich aus tatsächlich veröffentlichten konfigurierten eigenen WOFF2-Dateien. Im passenden Critical-Pfad dürfen nur exakt eigene unveränderte Hinweise einmal am Body-Anfang statt im Head erscheinen; Kollisionen und fremde Attribute bleiben nativ. Keine feste Volksgarage-Schriftliste und keine künstliche Zeitverzögerung. Bildhinweise können über `skye_preload_resources` auf den tatsächlichen gewählten Attachment-/Format-/Sizes-Vertrag abgebildet werden. Responsive Hinweise ohne redundante Fallback-Href verhindern einen doppelten Download in älteren Preload-Parsern. Es gibt keine allgemeine Hero-Heuristik, die beliebige Inhalte als geprüft erklärt.

### Zeichenabdeckung lokaler Schriften

Skye verwendet für Text standardmässig Systemschriften. Wenn ein Projekt
eigene WOFF2-Dateien aufteilt, gehört die Zeichenauswahl in dessen Generator.
Vergleiche für jeden Schriftschnitt die [Zeichentabelle der Datei](https://learn.microsoft.com/en-us/typography/opentype/spec/cmap)
mit den [`unicode-range`-Angaben](https://www.w3.org/TR/css-fonts-4/#unicode-range-desc)
im ausgelieferten CSS. Ein zu weit gefasster Bereich kann einen Download
auslösen, obwohl die Datei das benötigte Zeichen gar nicht enthält.

- Prüfe reale Inhalte einschliesslich Bildnachweisen, Zahlen mit Einheiten,
  bedingten Trennstrichen, kombinierten Akzenten und Symbolen aus
  Pseudoelementen. Berücksichtige auch geöffnete Formulare und Fehlermeldungen.
- Nimm häufig benötigte, tatsächlich vorhandene Zeichen in die Teilmenge auf.
  Behalte die vollständige Schrift für weitere unterstützte Zeichen.
  Prüfe bei fehlenden Zeichen die bisher verwendete Ersatzschrift. Leite
  aus einer einzelnen Schrift keine Ausschlussliste für andere Projekte ab.
- Gleiche die erzeugten Dateien und Regeln mit der Ausgabe nach Projektfiltern
  ab. Kontrolliere die [Preloads](website-delivery.md#font-hints) separat.
  Ein vorab angeforderter vollständiger Schriftschnitt kann den Spareffekt
  der Teilmenge aufheben.
- Öffne die betroffenen URLs mit leerem Browsercache in Chrome und WebKit.
  Vergleiche pro Schriftschnitt die angeforderten Dateien, übertragenen Bytes,
  Umbrüche und Textmasse mit der bisherigen Ausgabe. Prüfe auch einen Text,
  der die vollständige Schrift benötigt, sowie Vorschau und angemeldete Ansicht.

Der [Build-Test](../tests/build.test.mjs) prüft in Haupt-, Mobile- und
Critical-CSS die Zuordnung der Bereiche zu den Dateien mit Inhaltshash.
Die [Browsergegenprobe](testing.md#schriftdateien-und-zeichenbereiche)
prüft gesondert, welche Dateien ein konkreter Text anfordert.

## Optionszugriffe und Datenbankabfragen

Zähle `get_option()`-Aufrufe je Optionsname und ausgeführte SQL-Abfragen
getrennt. Core kann wiederholte Optionsaufrufe aus dem nativen Cache
bedienen. `wp_prime_option_caches()` bündelt kalte Abfragen für bekannte
Optionen, während die anschliessenden nativen Aufrufe ihre Filter und
Standardwerte behalten. Vergleiche den tatsächlichen PHP-Pfad mit denselben
Verbrauchern. [WordPress-Optionscache](https://developer.wordpress.org/reference/functions/wp_prime_option_caches/) ·
[WordPress-Abfragezähler](https://developer.wordpress.org/reference/functions/get_num_queries/).

Wenn ein Projekt Optionswerte innerhalb eines Requests wiederverwendet,
trenne die Identität von Website und Sprache von den Schlüsseln in der
Optionsschleife. Prüfe Wiederholungen im selben Kontext und den Wechsel
hin und zurück. Vergleiche die tatsächlichen Rückgabewerte auch für
angemeldete Benutzer und in der Vorschau. Wenn sich der Wert dort oder bei
einem Schreibvorgang ändern kann, muss der Aufrufer den neuen Wert erhalten.
Skye gleicht die drei bestehenden Theme-Einstellungen mit Website und
WordPress-Locale ab. Der allgemeine `get()`-Helper liest weiterhin über die
native Options-API. Bei einem Sprachplugin prüft das Projekt dessen
tatsächlichen Sprachkontext.

Wenn die Route mehrere vorbereitete Anhänge rendert, nimm alle tatsächlich
verwendeten IDs in die bestehende begrenzte Anhängeabfrage auf. Prüfe, ob
die Abfrage Beiträge und Metadaten für die nachfolgenden nativen
Bildaufrufe bereitstellt. Vergleiche den SQL-Unterschied separat von
Änderungen an den Optionsaufrufen. [Metadaten-Cache in `WP_Query`](https://developer.wordpress.org/reference/classes/wp_query/#caching-parameters).

### Sprachauflösung bei verknüpften Seiten und Menüs

Prüfe zuerst, wann das Sprachplugin die Beziehungen der einzelnen Seiten
liest. Der [Vergleich mit Polylang](testing-setup.md#wordpress-mit-polylang)
zeigt beide Fälle. Das Vorladen kann mehrere Einzelabfragen ersetzen.
Bei einer reinen ID-Abfrage mit festgelegter Sprache verursachte es
zusätzliche SQL-Abfragen. Skye aktiviert das Vorladen deshalb nur im Test.

**Verknüpfte Seiten.** Bei einer sekundären `WP_Query` kann Polylang
die ursprünglichen IDs aus `post__in` bereits in
[`parse_query`](https://developer.wordpress.org/reference/hooks/parse_query/)
übersetzen. [`pre_get_posts`](https://developer.wordpress.org/reference/hooks/pre_get_posts/)
folgt erst danach. Kennt das Projekt die freigegebenen Quell-IDs bereits,
prüfe unmittelbar vor der Abfrage
[`update_object_term_cache( $ids, 'page' )`](https://developer.wordpress.org/reference/functions/update_object_term_cache/).
Die Funktion berücksichtigt alle registrierten Taxonomien dieses Objekttyps.
Sie lädt keine Term-Metadaten vor. Behalte Sprachfilter, Reihenfolge und
Zugriffsregeln bei. Bei leerer Auswahl muss die bisherige Leeransicht bleiben.

**Menü.** WordPress kann [die Zielobjekte vorbereiten](https://developer.wordpress.org/reference/functions/update_menu_item_cache/),
bevor es die Permalinks bildet. Prüfe für das gewählte Menü am ersten
[`pre_wp_setup_nav_menu_item`](https://developer.wordpress.org/reference/hooks/pre_wp_setup_nav_menu_item/),
welche bekannten Ziele schon [im Post-Cache](https://developer.wordpress.org/reference/functions/wp_cache_get_multiple/)
liegen. Beschränke den Versuch auf veröffentlichte, frei zugängliche Seiten.
Lass fehlende Einträge aus. Eine zweite Menüabfrage verfälscht den Vergleich.
Der Filter erhält keine Menü-ID. Fehlt bei verschachtelten Aufrufen die
eindeutige Zuordnung zum Menü, behalte den nativen Ablauf bei.

Der [Testadapter](../tests/fixtures/menu-terms.php) reicht jedes Ergebnis
ungleich `null` unverändert weiter. Er lädt die Beziehungen höchstens einmal
und entfernt den Filter im `finally` des einzelnen `wp_nav_menu()`-Aufrufs.
Prüfe im Projekt alle Ausgaben von [`skye_navigation_model()`](../lib/presentation.php)
einschliesslich Mobilmenü und Navigation ohne JavaScript sowie eigene
Footermenüs. Vergleiche Links, Beschriftungen, Untermenüs, aktive Einträge
und Bedienung je Sprache. Prüfe auch Sprachwechsel, fehlende Übersetzungen
und geschützte Vorschauen. Zähle die SQL-Abfragen samt Vorladen und miss
die gesamte Route [über PHP-FPM](#php-fpm-und-cachevergleich).

## PHP-FPM und Cachevergleich

Vergleiche beide Zustände auf einer abgeschirmten Stage oder isolierten Kopie.
Halte Theme-Build, Datenstand und Plugins gleich. Verwende dieselbe PHP-FPM- und
OPcache-Konfiguration, dieselbe Aufwärmphase und Stichprobengrösse. Rufe dieselben
öffentlichen Seiten anonym auf und umgehe in beiden Messreihen alle Seitencaches,
auch bei Proxy und CDN. Ordne jede Messung einem ausgeführten FPM-Request
zu, etwa über ein privates
Request-Protokoll mit `PHP_SAPI` gleich `fpm-fcgi`. Halte Laufzeiten, Anzahl
der Aufrufe, Datenbankabfragen und auffällige Aufrufer je Route fest. Ist
kein sicherer Vergleich möglich, gehört die fehlende Baseline in den Nachweis.
[PHP-Laufzeitschnittstelle](https://www.php.net/manual/en/function.php-sapi-name.php).

Sichere auf der Testinstallation vor der Messung die Cache-Konfiguration und
die Identität des Drop-ins. Verwende die unterstützte vorübergehende Einstellung
der installierten Integration. Das Original Redis Object Cache unterstützt
`WP_REDIS_DISABLED` vor dem WordPress-Bootstrap, sodass das Drop-in auf der
Festplatte bleiben kann. Prüfe im Messrequest den tatsächlichen Cache-Pfad.
Halte die Drop-in-Datei und den Rückgabewert von
[`wp_using_ext_object_cache()`](https://developer.wordpress.org/reference/functions/wp_using_ext_object_cache/)
getrennt fest. Ohne Drop-in war der Wert in beiden lokalen Installationen
`null`. Prüfe den Wert als Boolean. Auch ein aktiver externer Cache sagt
für sich allein nichts über die Verbindung zu Redis aus.
Schreibe einen eindeutigen Schlüssel mit einem nichtnumerischen Teststring
über `wp_cache_set()` und bestätige den Erfolg. Prüfe den exakten String und
`$found === true` im selben Request.
In einem neuen Request muss dieser Schlüssel bei laufendem Fallback fehlen
(`$found === false`).
Bei Redis Object Cache 3.0.1 können `wp redis disable` und `wp redis enable`
bei einem Zustandswechsel den Redis-Cache leeren. Verwende diese Befehle in
dieser Version nicht als Messschalter für eine gemeinsam genutzte Datenbank.
[Redis-Konfiguration](https://github.com/rhubarbgroup/redis-cache#configuration) ·
[Originale CLI-Befehle in 3.0.1](https://github.com/rhubarbgroup/redis-cache/blob/3.0.1/includes/cli/class-commands.php) ·
[WordPress-Cache-Start](https://developer.wordpress.org/reference/functions/wp_start_object_cache/).

Stelle die ursprüngliche Einstellung nach der Messung auch bei einem Fehler
wieder her. Bestätige Drop-in, Verbindung, Client und den vorgesehenen
Cache-Namensraum in neuen FPM-Requests. Prüfe die Persistenz mit einem neuen,
eindeutigen Schlüssel in einer persistenten Testgruppe. Verwende
einen nichtnumerischen Teststring mit befristeter Gültigkeit, da Predis einen
numerischen Wert als String zurückgeben kann. Prüfe, dass `wp_cache_set()`
erfolgreich war. Lies in einem separaten Request mit
`wp_cache_get( $key, $group, false, $found )` und verlange `true` für `$found`
sowie exakte Stringgleichheit bei aktiver Redis-Verbindung. Prüfe beim
Überschreiben mit einem zweiten Teststring erneut den Schreiberfolg. Lies
den aktualisierten Wert in einem weiteren Request zurück und bestätige die
gleiche Trefferbedingung. Verlange einen erfolgreichen
Aufruf von `wp_cache_delete()` für den Testschlüssel. Bestätige in einem neuen
Request bei aktiver Verbindung und vor dem vorgesehenen Ablauf `$found === false`.
Räume auch nach einem Fehler nur die eigenen Testschlüssel auf.
[WordPress-Cache-API](https://developer.wordpress.org/reference/functions/wp_cache_get/) ·
[Speichern](https://developer.wordpress.org/reference/functions/wp_cache_set/) ·
[Gezieltes Löschen](https://developer.wordpress.org/reference/functions/wp_cache_delete/).

## Messwerte je Lauf

Ordne jede Messung der tatsächlichen URL, dem Build und dem Zeitpunkt mit
Zeitzone zu. Halte Profil, Gerät oder Emulation, Browser- und Werkzeugversion,
Netzstandort und Cachezustand fest. Bewahre die Einzelwerte samt Ausfällen
auf. Vergleiche Median und Spannweite nur innerhalb derselben Messreihe.

| Messung | Nachweis |
| --- | --- |
| Lokales Lighthouse | Bericht mit Drosselung, Punktzahl, FCP, LCP und Speed Index in Millisekunden. Den Browserablauf mit Netzwerkspur gesondert kennzeichnen. |
| Öffentlicher Prüfdienst | Je Dienst und Gerät den Testlink, Messzeitpunkt und tatsächlichen Wert festhalten. Bei [PageSpeed Insights](https://developers.google.com/speed/docs/insights/v5/reference/pagespeedapi/runpagespeed) den einzelnen Lighthouse-Lauf von aggregierten Felddaten trennen. |
| PHP-FPM | Aufruf zuordnen und den [Cachezustand](#php-fpm-und-cachevergleich) in diesem Request belegen. Beginn, Ende und Dauer des Messfensters angeben. Arbeit nach Beginn von `shutdown` separat ausweisen. |
| Datenbank | [Gesamtzahl der Abfragen](https://developer.wordpress.org/reference/functions/get_num_queries/) und Zahl der [zeitlich erfassten Abfragen](https://developer.wordpress.org/reference/hooks/log_query_custom_data/) mit deren summierter Dauer festhalten. Frühe Abfragen können ausserhalb der Messung liegen. Keine Abfragetexte oder Anfragedaten speichern. |

Prüfe Zeitgrenzen am ungerundeten
[`numericValue` mit der zugehörigen Einheit](https://github.com/GoogleChrome/lighthouse/blob/main/types/lhr/audit-result.d.ts)
des jeweiligen Audits. Bei einer Vorgabe von höchstens 1,2 s entscheidet
für den mobilen Speed Index der Vergleich mit 1200 ms. Eine Anzeige von
«1,2 s» oder eine [Punktzahl von 100](https://developer.chrome.com/docs/lighthouse/performance/performance-scoring)
allein lässt diese Frage offen.

Bei stark streuenden Zeiten miss im selben Zeitfenster vom Webserver aus
und über einen zweiten Netzstandort. Verwende eine unveränderte Kontrollseite.
Vergleiche die Zeit bis zum ersten Byte mit der FPM-Messung nur für die
zugehörige Anfrage. Eine stabile Servermessung erklärt die Ursache einer
externen Verzögerung noch nicht. Liegt ein Prüfdienstlauf ausserhalb des
belegten Fensters ohne Redis, führe ihn separat und bestätige die
wiederhergestellte Persistenz.

## Messstand und Grenzen

Auf dem am 04.11.2026 mit Node 14 erzeugten V6-Alpha-Build: vollständige Haupt-CSS 365.655 Byte, Mobile-Peer 283.731 Byte, Critical-CSS 80.467 Byte und eigener Drawer-/Menu-Einstieg 50.443 Byte. Der Mobile-Peer ist gegenüber der vollständigen Datei desselben Builds rund 22 Prozent kleiner. Dies sind Rohgrössen vor HTTP-Kompression, keine gemessene Ladezeit oder ein allgemeines Lighthouse-Versprechen. Das Alpha-Upgrade ist kein Vergleich mit dem älteren V5-Design. Kleine Änderungen an eigenen Quellen verändern die Inhaltsnamen und diese Werte.

Native Gegenprüfungen auf WordPress 6.8.12 und 7.1.4 belegen 46 Skriptstrategie-, 99 Formular- und 51 leere-Stylesheet-Aussagen. Hinzu kommen unabhängige Pfad-/Manifest-/Icon-/Formdescriptor- und Critical-/Preload-Gegenprüfungen gegen echte Core-Parser und Register. Ein zusätzlicher echter Chrome-155-Browserlauf auf macOS prüft den ausdrücklich zugelassenen synthetischen ersten Viewport bei 390 und 1440 CSS-Pixeln: Die vollständige CSS-Antwort wird bis nach `DOMContentLoaded` zurückgehalten; Navigation, Überschriftgeometrie, einmaliger Abruf, No-JS und spätes Opt-out bleiben korrekt. Das ist eine kontrollierte Testseite ohne beliebigen Seiteninhalt, keine automatische Freigabe produktiver Layouts. `tests/browser-critical.cjs` installiert seine Fixture nur vorübergehend in der isolierten lokalen Testsite und entfernt sie auch bei Fehlern. Der vollständige Browser-/Geräte- und Mediennachweis steht in den jeweiligen globalen Test-/Mediendokumenten. Fehlende Geräte und Versionen bleiben offene Abnahmelücken.

Der Einmaligkeitsnachweis zählt vollständig abgeschlossene HTTP-200-Übertragungen. Durch das Test-Routing vor der Netzwerkfreigabe abgebrochene Versuche ohne Antwort und ohne Abschluss übertragen keine CSS-Datei; alle anderen zusätzlichen oder ungeklärten Versuche bleiben ein Fehler. Vollständiges Request-Tracking und die dem nativen Link zugeordnete geparste CSSOM sichern diese Unterscheidung ab. Einzelheiten und Grenzen stehen unter [Buildprüfung](build-deployment.md).

Offizielle Verträge: [Skriptstrategien](https://developer.wordpress.org/reference/functions/wp_enqueue_script/), [Stylesheet-Tag](https://developer.wordpress.org/reference/hooks/style_loader_tag/), [Gravity-Forms-Postrender](https://docs.gravityforms.com/gform_post_render_script/), [HTML-API](https://developer.wordpress.org/reference/classes/wp_html_tag_processor/). Die Implementierung verallgemeinert die in `docs/build-deployment.md` genannten abgeschlossenen Website-Commits; Website-Inventare, Branding und CDN-Provider wurden nicht übernommen.
