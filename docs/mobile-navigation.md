# Native mobile Navigation ab Skye 3.2

Der Parentstandard verwendet ein vollflächiges natives `<dialog>` mit grosser,
linksbündiger Navigation, einem sichtbaren Menü-/Schliessen-Text und ruhiger
Bewegung. Vorbild für die Anordnung war die am 04.11.2026 gelesene
Volksgarage-Navigation; deren Markenfarben, jQuery und Bootstrap-Collapse-Code
werden nicht übernommen. Skye behält Bootstrap 6 Alpha und dessen bisherige
Drawer-/Menu-APIs unverändert. Der neue Controller verwendet die native
Dialog-API und lädt keine zweite Bootstrap-/Floating-UI-Instanz.

## Aktivierung und kleine Assets

Im Parent ist der neue Standard automatisch aktiv. Bestehende Child-Themes
behalten ihren eigenen Header und entscheiden sich ausdrücklich für die neue
Komponente:

```php
add_filter( 'skye_mobile_navigation_enabled', '__return_true' );
```

Der öffentliche Filter erlaubt auch ein Parent-Opt-out. Enqueue erfolgt nur bei
aktivierter Integration und einem tatsächlich zugewiesenen Menü an der
konfigurierten Location. Es gibt zwei unabhängige native Handles:

| Handle | Quelle | Verhalten |
| --- | --- | --- |
| `skye/mobile-navigation` | `assets/scripts/mobile-navigation.js` | Keine Abhängigkeiten; `defer`, Footer. |
| `skye/mobile-navigation-style` | `assets/styles/mobile-navigation.scss` | Vollständige kleine Komponenten-CSS. |

Beide URLs stammen ausschliesslich aus dem **Parentmanifest**. Ein eigenes
Childmanifest kann sie nicht in fehlende Childdateien umlenken.
`MobileNavigation::asset_uri( 'mobile-navigation.js' )` beziehungsweise `.css`
liefert genau diese beiden geprüften URLs. Fehlende Builddateien verhindern
beide Enqueues; es werden keine ungeprüften Source-URLs ausgegeben. Native
WordPress-Assetfilter, einschliesslich der konfigurierten CDN-Zuordnung, bleiben
wirksam. Strenge projektspezifische Assetpläne müssen diese zwei neuen eigenen
Handles ausdrücklich anhand der tatsächlichen Parentversion/-URLs zulassen.
Andernfalls gilt deren vollständiger nativer Fallback. Die bisherige
`skye/js`-Kompatibilitätsdatei wird nicht pauschal entfernt oder umdefiniert.

## Explizites Modell und native Menüidentitäten

```php
use Rocketsky\Skye\Packages\MobileNavigation;

$ui = MobileNavigation::model();
```

`skye_mobile_navigation_options` filtert die Standardwerte. Ein optionales Array
an `model()` überschreibt sie pro Instanz. Verfügbare Schlüssel:

- `id`: eindeutige Dialog-ID, höchstens 48 ASCII-Zeichen; beginnt mit einem
  Buchstaben, danach Buchstaben/Ziffern/Bindestrich/Unterstrich.
- `breakpoint`: genau 768, 992 oder 1200 CSS-Pixel; Standard 1200. CSS und
  `matchMedia` verwenden dieselbe Grenze, ohne getrennte Resize-Pollingschleife.
- `location`: native registrierte Location; Standard `primary_navigation`.
- `label`, `title`, `open_text`, `close_text`, `open_label`, `close_label`:
  übersetzbare, begrenzte reine UI-Texte. Der sichtbare Text muss im zugänglichen
  Buttonnamen enthalten bleiben, etwa «Menü» / «Menü öffnen».

Desktop, Dialog und native Detailsfallback sind **drei getrennte native
Serialisierungen**. Für jede wird ein anderer eigener Prefix gesetzt:

```php
$arguments = array(
	'theme_location' => $ui['location'],
	'container' => false,
	'echo' => false,
	'fallback_cb' => false,
	'depth' => 0,
	'skye_bootstrap' => false,
	'menu_class' => 'project-desktop-menu',
);
$desktop = wp_nav_menu( MobileNavigation::menu_args( $arguments, $ui['id'] . '-desktop' ) );
$arguments['menu_class'] = 'skye-navigation-menu';
$mobile = wp_nav_menu( MobileNavigation::menu_args( $arguments, $ui['id'] . '-mobile' ) );
$arguments['menu_class'] = 'skye-menu-fallback';
$fallback = wp_nav_menu( MobileNavigation::menu_args( $arguments, $ui['id'] . '-fallback' ) );
```

`menu_args()` erhält sämtliche Native-/Providerargumente und ergänzt `menu_id`
sowie den ausdrücklichen Marker `skye_navigation_id_prefix`. Der öffentliche
`nav_menu_item_id`-Filter stellt ausschliesslich für markierte Ausgaben eindeutige
`<prefix>-item-<ID>`-Werte her. Das geschieht nach Cores Wiederholungsfilter, der
sonst bei derselben gespeicherten Menüitem-ID spätere IDs entfernt. Unmarkierte
Menüs behalten ihren früheren Providerwert oder die native leere Wiederholungs-ID.
Es werden keine fertigen HTML-Strings mit Regex repariert und keine Core-Hooks
entfernt. Provider mit eigenen zusätzlichen IDs im Item-HTML müssen auch diese
bereits bei ihrer nativen Ausgabe eindeutig halten.

`mobile` und `fallback` benötigen alle gewünschten Hierarchieebenen (`depth=0`)
und keine ausschliesslich JavaScript-bedienbaren Submenu-Toggles. Der Parent
bereitet die drei Pfade in `skye_navigation_model()` vor und erhält dessen
bisherige `html`-/`fallback`-Schlüssel. Child-Themes übergeben ihr Modell explizit:

```php
get_component( 'navigation/mobile', false, array(
	'mobile_navigation' => $ui,
	'navigation' => array(
		'html' => is_string( $desktop ) ? $desktop : '',
		'mobile' => is_string( $mobile ) ? $mobile : '',
		'fallback' => is_string( $fallback ) ? $fallback : '',
	),
) );
```

Ohne vollständiges Mobile-/Fallback-HTML bleibt das vollständige statische
Desktop-HTML in allen Breiten sichtbar; eine unvollständige Providerantwort
darf die Navigation nicht verschwinden lassen. Menü-HTML ist die Ausgabe des
nativen vertrauenswürdigen Renderers, kein ungeprüftes redaktionelles Roh-HTML.

## Stabile Marke und Ereignisse

Der Logo-Link oder sein Wrapper im selben `<header>` kann
`data-skye-navigation-brand-for="<Dialog-ID>"` tragen. Sobald der Browser
den Dialog geöffnet hat, verschiebt Skye diesen Knoten in den Dialogkopf.
Beim Schliessen kehrt er an seinen ursprünglichen Platz zurück. So bleiben
die SVG-IDs und die Ereignisbehandlung am Logo erhalten.

Im Flex-Layout des Standardheaders reserviert ein leeres `<span>` den
Platz des Logos, solange der Dialog offen ist. Skye misst dazu bei jedem
Öffnen die [Breite und Höhe](https://drafts.csswg.org/cssom-view/#dom-htmlelement-offsetheight)
des markierten Elements. Der Platzhalter enthält keinen Link und ist für
Hilfstechnologien ausgeblendet. In eigenen Kopfzeilen den Platzbedarf bei
Umbruch separat prüfen, insbesondere bei Aussenabständen oder einem
Logo direkt im Fliesstext.

Vom Komponentenroot bubblen zwei `CustomEvent`s:

- `skye:navigation:opened` nach nativer Modalaktivierung und anfänglicher
  Fokusübergabe, `detail = { id, reason: 'toggle' }`.
- `skye:navigation:closed` nach Schliessen, Markenrückgabe und Fokusbereinigung,
  `detail = { id, reason }`. Gründe: `close`, `escape`, `fragment`, `link` oder
  `breakpoint`. Es werden keine Menüdatensätze oder privaten Daten übertragen.

Damit kann das Theme seine eigene Bewegungspolitik anpassen. Ereignisse ändern
keine Navigation und dürfen keine erforderlichen Links unterdrücken.

## Darstellung und Zugänglichkeit

Die CSS-Variablen werden auf `.skye-mobile-navigation` überschrieben:
`--skye-navigation-bg`, `--skye-navigation-color`, `--skye-navigation-accent`,
`--skye-navigation-font`, `--skye-navigation-link-size`,
`--skye-navigation-link-weight`, `--skye-navigation-padding` und
`--skye-navigation-content-width`. Farben und Schrift sind somit projektbezogen;
das Basistheme enthält keine fremde Markenpalette. Safe-Area-Abstände,
scrollbarer Inhalt, mindestens 44-Pixel-Steuerungen und umbrochene lange Links
gehören zum Standard. Die kurze Komponentenanimation endet bei `reduce` sofort.

`showModal()` liefert native Modalität und Hintergrund-Inertheit. Der Controller
setzt `aria-expanded`, fokussiert den ersten wirklichen Menülink und enthält Tab
und Shift+Tab im Dialog. Escape und die sichtbare Schliessen-Schaltfläche wirken
auch während der Öffnungsanimation. Alte Animation-/Close-Callbacks können einen
neu geöffneten Dialog nicht nachträglich schliessen. Beim Wechsel zum Desktop
werden Dialog, Scrollgrenze und Marke bereinigt; Fokus geht auf ein sichtbares
passendes Desktopziel. Es wird kein `role=menu` für normale Website-Links gesetzt.

Für reale Same-Document-Fragmente wird der Dialog zuerst geschlossen und danach
das Ziel fokussiert und angesteuert. Nur ein dafür nötiger temporärer negativer
Tabindex wird nach Fokusverlust entfernt. Modifierklicks, Downloads, neue Fenster
und fremde Dokumente behalten ihre native Navigation. Reduzierte Bewegung gilt
auch für die Fragmentansteuerung.

## Fixierte Kopfzeile und vergrösserte Schrift

Solange ein Skye-Dialog offen ist, sperrt `overflow: hidden` am Wurzelelement
das Scrollen. Am `body` verhindert `overflow: clip` einen zweiten
[Scrollcontainer](https://www.w3.org/TR/css-overflow-3/#overflow-properties).
Eine [Sticky-Kopfzeile](https://www.w3.org/TR/css-position-3/#sticky-pos)
behält damit beim Ausblenden des Dialogs ihren Bezug zum sichtbaren
Seitenausschnitt. Nach dem Schliessen gelten wieder die ursprünglichen Regeln.
Der Standardheader bleibt im normalen Seitenfluss.

Vor jedem Öffnen vergleicht Skye `window.innerWidth` mit
`document.documentElement.clientWidth`. Belegt die Scrollleiste Platz,
erhält das Wurzelelement für die Dauer der Sperre
[`scrollbar-gutter: stable`](https://www.w3.org/TR/css-overflow-3/#scrollbar-gutter-property).
Andernfalls bleiben die Einstellungen des Projekts erhalten. Beim
Schliessen oder bei einem Fehler entfernt Skye die Markierung am Dialog.

Im Dialog können Markenlink und Schliessen-Schaltfläche auf zwei Zeilen
umbrechen. Die native Untermenüliste beginnt im Dialog und im
`<details>` unter ihrem Elternlink. So bleibt die Zeilenbreite auch mit der
Flex-Regel von Bootstrap für `.menu-item` nutzbar. Die Desktopnavigation
behält ihr eigenes Layout.

Ohne JavaScript steht auf mobilen **und Desktopbreiten** ein echtes
`<details><summary>` mit sämtlichen Fallbacklinks bereit. Bei fehlgeschlagenem
Komponentenscript bleibt zumindest die mobile native Detailsfunktion erhalten;
Desktoplinks bleiben separat nativ. Fehlende `showModal()`-Unterstützung aktiviert
keinen defekten JavaScriptbutton. Ein bereits ausdrücklich geöffnetes natives Detailsmenü bleibt auch bei spät
geladenem JavaScript geöffnet. Der unverstärkte Summary- und verstärkte
Buttonzustand teilen dieselbe kompakte Geometrie.

## Navigation beim Ändern der Ansichtsbreite

Wechsle im selben Tab ohne Neuladen knapp unter und über die im Projekt
verwendete Menügrenze. Prüfe in beiden Richtungen, welche Menülinks und
Auslöser sichtbar und per Tastatur erreichbar sind. Halte bei einer
Viewport-Regel auch den Wert von `matchMedia` fest. Bei einer
Containerabfrage miss die Breite des Containers, von dem die Regel
abhängt. Ein geänderter `matchMedia`-Wert allein belegt den sichtbaren
Menüwechsel nicht. [CSS-Grössencontainer](https://developer.mozilla.org/en-US/docs/Web/CSS/Reference/Properties/container-type).

Drücke beim Wechsel zurück zur schmalen Ansicht einmal Enter, sobald der
Menüknopf sichtbar ist. Prüfe, ob der Dialog offen bleibt und der erste
Menülink den Fokus hat. Im WebKit-Test war der Knopf bei 1199 CSS-Pixeln
schon bedienbar, während die beim Start registrierte Medienabfrage noch
den Desktopzustand meldete. Das `change`-Ereignis folgte erst nach dem
Klick. Der [Controller](../assets/scripts/mobile-navigation.js) liest beim
Öffnen und beim Zurückgeben des Fokus die aktuelle Breitenabfrage.
Der registrierte Listener schliesst weiterhin das Menü beim Wechsel zum
Desktop. Der [Regressionstest](../tests/mobile-navigation.test.cjs) trennt
die beiden Zeitpunkte gezielt.

Wiederhole den Wechsel auch in WebKit mit offenem Mobilmenü auf Seiten mit
und ohne Grössencontainer sowie mit Formularen in verschachtelten Templates.
Kontrolliere beim Umschalten den Fokus und prüfe auf dem Rückweg erneut die
Bedienung. Ohne JavaScript muss das vorgesehene native Menü nach dem
Breitenwechsel weiterhin zu einem echten Untermenüziel führen. Wenn eine
Projektregel angepasst wird, vergleiche auch die Anordnung der vorhandenen
Inhalte, etwa Karten oder Formulare, auf beiden Seiten der Grenze.

## Teilbare Auswahllisten

Wenn ein Projekt die Auswahl bei ausgefallenem Sitzungsspeicher über die
URL weitergibt, prüfe alle tatsächlich ausgegebenen Links zur Liste. Dazu
gehören das Desktop- und Mobilmenü, der native Menüpfad ohne JavaScript
und Links oder Buttons im Inhalt, soweit sie dieselbe Liste öffnen.
Prüfe jeweils das tatsächliche Ziel und die dort sichtbare Auswahl.
Öffne eine geteilte Adresse auch direkt in einem frischen Kontext.
Explizit geteilte Listen behalten ihre Auswahl. Links zu fremden Zielen
behalten ihre Adresse. Ein übermitteltes Formular verwendet weiterhin
seine kanonischen Feldwerte.

Prüfe in frischen Browserkontexten zwei Fehlerfälle getrennt. Sperre im
ersten den Zugriff auf `sessionStorage`. Hinterlege im zweiten zuerst eine
alte Auswahl und lass beim nächsten Speichern nur `setItem()` mit
`QuotaExceededError` scheitern. Vergewissere Dich, dass der alte Wert
weiterhin lesbar ist. Wähle eine andere Liste, folge den vorgesehenen Links
und gehe im selben Tab zurück und wieder vorwärts. Auf einer Adresse mit
expliziter Auswahl muss diese gültig bleiben. Der alte Speicherwert darf
weder die URL überschreiben noch eine andere Auswahl anzeigen.
[Sitzungsspeicher](https://developer.mozilla.org/en-US/docs/Web/API/Window/sessionStorage) ·
[Fehler beim Schreiben](https://developer.mozilla.org/en-US/docs/Web/API/Storage/setItem).

Führe zusätzlich zum normalen Playwright-Lauf einen
[Chrome-Lauf mit Verlaufscache](testing.md#chrome-verlaufscache-prüfen) aus.
Prüfe in beiden Richtungen die sichtbaren Bedienelemente, Filter und die
Auswahl gegen die wieder aufgerufene URL.

### Initialisierung der Auswahlliste

Halte auf der vorgesehenen Route das tatsächlich registrierte Listenskript
kurz zurück und gib es nach dem sichtbaren ersten Seitenaufbau frei.
Wiederhole den Ablauf mit einer leeren, einer per URL geteilten und einer
im Browser gespeicherten Auswahl. Blockiere das Skript für einen separaten
Fehlerlauf. Miss vor und nach der Freigabe auf schmaler und breiter Ansicht
die Höhe der Aktionszeile und die Position des Folgeformulars. Prüfe, ob
das Formular aus der Liste direkt per Tastatur und über seinen Anker
erreichbar bleibt. Eine kleine Bewegung in der Aktionszeile kann mit
einem deutlich grösseren Versatz des Folgeformulars zusammenfallen.

Reserviere bei Bedarf den Platz für die tatsächliche Aktionszeile. Gleicht
das Projekt Liste und Folgeformular beim Start ab, zeige die passende
Anfrageaktion, sobald die Auswahl feststeht. Der vorgesehene Ersatzweg
muss nach einer begrenzten Wartezeit auch bei einem Skriptfehler
erreichbar sein.

Bei einem Foto, das nur zur leeren Liste gehört, reserviere die Bildfläche
über das Seitenverhältnis. Lass das native Lazy-Bild während der
Entscheidung ausserhalb des Layouts, ohne es vorzuladen. Zeige es bei
einer bestätigten leeren Auswahl. Miss in frischen Browserkontexten für jede unterstützte
Engine die tatsächlichen Bildabrufe vor und nach der Klärung. Bei
gefüllter Liste soll dieses Foto ausbleiben. Entferne danach den letzten
Eintrag und kontrolliere, ob das Bild erscheint und der Fokus zu einer
gültigen nächsten Aktion gelangt.
[Seitenverhältnis](https://developer.mozilla.org/en-US/docs/Web/CSS/Reference/Properties/aspect-ratio) ·
[Natives Lazy Loading](https://web.dev/articles/browser-level-image-lazy-loading).

## Tatsächliche Prüfung und Grenzen

Der [Browsertest](../tests/browser.cjs) liest den Umschaltpunkt aus der
gerenderten Navigation. Im selben Tab wechselt die Breite von 390 auf 1199,
1200, 1199 und zurück auf 390 CSS-Pixel. Mit JavaScript öffnet der Test das
Menü jeweils knapp unter der Grenze. Beim Wechsel auf den Desktop prüft er
das Schliessen und den Fokus auf dem ersten Link. Ohne JavaScript bleibt das
geöffnete `<details>` samt Untermenü über alle Breiten bedienbar.
[Playwright zur Änderung der Ansichtsbreite](https://playwright.dev/docs/api/class-page#page-set-viewport-size).

Für den zweiten Fall erhält die echte Skye-Kopfzeile nur im Test
`position: sticky`. Der Test verlängert den Hauptbereich, scrollt ans
Seitenende und öffnet das Menü bei 100 und 200 Prozent Schriftgrösse.
Vor dem Öffnen vergleicht er die Scrollposition mit dem tatsächlichen
Seitenende. Beim Öffnen und nach dem Schliessen darf sie sich um höchstens
einen CSS-Pixel ändern. Die Breite des `body` muss beim Öffnen gleich
bleiben. Der Test prüft ausserdem, ob der Markenlink die Schaltfläche zum
Schliessen überdeckt, wo die Kopfzeile beim Schliessen steht und ob
der Menüknopf den [Fokus zurückerhält](https://www.w3.org/WAI/ARIA/apg/patterns/dialog-modal/).
Die Schriftgrösse wird am Wurzelelement gesetzt.
Den Seitenzoom und konkrete Projektlogos separat prüfen.

Am 26.12.2026 lag die Kopfzeile im WebKit-Vergleich bei 390 × 844 CSS-Pixeln
mit der bisherigen Sperre um die Scrollstrecke oberhalb des sichtbaren
Bereichs. In den korrigierten Einzeltests blieb ihre Oberkante bei 0
CSS-Pixeln. Scrollposition und Fokus stimmten nach dem Schliessen in
Chromium 156.0.8078.80, Firefox 157.0 und WebKit 27.2 überein. Geprüft wurde
mit Tastatur, in Chromium und WebKit zusätzlich mit Touch-Emulation.
Die Läufe verwendeten Playwright 1.64.1 unter Linux mit WordPress 7.1.4
und PHP 8.3.37.

Im [WebKit-Lauf vom 26.12.2026](https://github.com/rktsky/wptheme.skye/actions/runs/51924139214/job/160538751083)
wich die Scrollposition nach dem Schliessen ab. Bei der Wiederholung auf
WordPress 7.2 sprang die Seite schon vor dem Öffnen zur vorherigen
Sprungmarke zurück. Der Test prüft den Menülink zur Sprungmarke inzwischen
erst nach dem Versuch am Seitenende.

Bei 390 × 900 CSS-Pixeln und 200 Prozent Schriftgrösse trat ein zweiter
Fehler auf. Der Markenlink stand über dem Menüknopf. Beim Verschieben
des Links schrumpfte der Header von 168 auf 120 CSS-Pixel. WebKit setzte
die Scrollposition von 2439 auf 2391 zurück. Mit dem Platzhalter und der
geänderten Reihenfolge beim Öffnen blieb die Position in 20 lokalen
Wiederholungen mit der Tastatur bei beiden Schriftgrössen erhalten.

In Chromium verkleinerte die bisherige Scrollsperre die Seitenbreite im
Test ohne sichtbare Scrollleiste von 390 auf 375 CSS-Pixel. Bei doppelter
Schriftgrösse änderte sich der Zeilenumbruch und die Seite verschob sich
um 67 CSS-Pixel. Mit der angepassten Regel blieb die Breite bei 390
CSS-Pixeln. Ein zweiter Lauf mit Chromium unter Xvfb und sichtbarer
Scrollleiste bestätigte bei derselben Fensterbreite die ursprünglichen
375 CSS-Pixel auch bei offenem Menü. In beiden Läufen blieb die
Scrollposition bei 100 und 200 Prozent Schriftgrösse unverändert.

Für die Abnahme ohne JavaScript das native `<details>` bei schmaler Breite über
`<summary>` öffnen und einen Link aus einem verschachtelten Untermenü anklicken.
`tests/browser.cjs` prüft bei 390 × 844 CSS-Pixeln die aufgerufene Seiten-ID und
die sichtbare Hauptüberschrift der Unterseite. So fällt auch CSS auf, das das
Untermenü trotz geöffnetem Menü verdeckt. Für Kunden-Forks diesen Ablauf mit
den tatsächlich geladenen Projektstyles und einem zugewiesenen Menü wiederholen.

Am 22.12.2026 bestanden Chrome 159.0.8154.113 und Playwright-Firefox 157.0
unter macOS 14.8.3 den vollständigen Browserlauf mit WordPress 7.1.4 und
PHP 8.3.36. Der Untermenülink führt in beiden Läufen zur erwarteten Unterseite.
Eine separate lokale Gegenprobe mit per CSS ausgeblendetem Untermenü scheiterte
beim Linkklick wie erwartet. Die schmale Ansicht wurde im Desktopbrowser
emuliert. Der Test verwendet Playwrights Browserkontext ohne JavaScript und
seinen normalen Klick mit Sichtbarkeitsprüfung.
[Playwright-Browserkontext](https://playwright.dev/docs/api/class-browser#browser-new-context-option-java-script-enabled)
und [Klickprüfungen](https://playwright.dev/docs/actionability).

Am 04.11.2026 lokal: Node 14.21.3-Build/Watch- und Releaseharness, alle 13
PHP-Regressionsprozesse, nativer WordPress-7.1.4-Menü-/Assettest (53 Assertions)
und vier Controller-VM-Szenarien mit tatsächlichem Quellprogramm. Der moderne
Node-24-Testharness bleibt getrennt vom Produktionsbuild. VM-DOM-Fixtures
belegen Zustands-/Racegrenzen und sind keine Browser- oder Gerätetests.

Die bestehende CI prüft Chromium, Firefox und WebKit mit der echten lokalen
WordPressinstallation: 320/390/768/1440 Pixel, Native-Modalität, Fokus-/Tabgrenzen,
Escape, Markenidentität, Breakpointwechsel, Fragmentlinks, global eindeutige
IDs, No-JavaScript auf Desktop/Mobil, Scriptfehler, reduzierte Bewegung und
Touch-/Querformatemulation. Deren Ergebnis zählt erst nach tatsächlicher
Ausführung. Die Abnahme auf physischen iOS- und Androidgeräten sowie in
Safari und Edge bleibt separat.

Offizielle Primärquellen, geprüft am 04.11.2026:
[Bootstrap-6-Drawer](https://getbootstrap.com/docs/6.0/components/drawer/),
[WAI-ARIA-Modalvertrag](https://www.w3.org/WAI/ARIA/apg/patterns/dialog-modal/),
[nativer Menu-Serializer](https://developer.wordpress.org/reference/functions/wp_nav_menu/),
[öffentlicher Item-ID-Hook](https://developer.wordpress.org/reference/hooks/nav_menu_item_id/),
[bedarfsabhängige Menüerkennung](https://developer.wordpress.org/reference/functions/has_nav_menu/)
und [nativer Script-Enqueue](https://developer.wordpress.org/reference/functions/wp_enqueue_script/).
