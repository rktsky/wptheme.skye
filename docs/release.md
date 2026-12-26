# Qualität und Release-Verzeichnis

## Lokaler Export

Ein Release entsteht aus einem sauberen, vollständig committeten Checkout. Redis und ACF PRO sind weiterhin separate Originalpakete und werden nicht eingebettet. Bootstrap ist auf `6.0.0-alpha.2` festgelegt.

```sh
node --version # v14.21.3
npm --version # 6.14.18
npm ci --ignore-scripts
npm audit --audit-level=moderate
node tools/release.mjs /absoluter/existierender/elternordner/skye-release
```

Gib einen neuen Ordner ausserhalb des Quellcheckouts an. Sein übergeordneter
Ordner muss existieren. Der Export vergleicht Paketname und Version in
`package.json` und dem [npm-6-Lockfile](https://docs.npmjs.com/cli/v6/configuring-npm/package-lock-json/).
Er entpackt den erfassten Commit mit `git archive` in ein temporäres Verzeichnis.
In den ersten 8192 Bytes der exportierten
[style.css](https://developer.wordpress.org/themes/core-concepts/main-stylesheet/)
müssen Name und Version des Themes eindeutig und vollständig angegeben sein.
Die Version muss mit dem Paket übereinstimmen. Ein `Template`-Header würde ein
Parent-Theme voraussetzen. Skye lehnt ihn für diesen eigenständigen Export ab.
Kurze PHP-Tags vor den Feldern lesen die geprüften WordPress-Versionen
[unterschiedlich](https://developer.wordpress.org/reference/functions/get_file_data/).
Lass sie weg.

Nach der Header- und Lizenzprüfung baut das Programm die Assets. Es prüft den
Gitstand nach dem Build und vor der Übergabe an den Zielpfad erneut. Bei einem
Fehler entfernt es ausschliesslich sein temporäres Verzeichnis. Es erzeugt
keine ZIP-Datei und veröffentlicht oder installiert nichts. `README.md` und
`CHANGELOG.md` sind öffentlich lesbar. Lege Projektabnahmen unter
`docs/project.md` ab und halte private Betriebsdaten ganz aus Git heraus.

`.gitattributes` ist die verbindliche Exportgrenze. Tests, Tools, interne Dokumentation, CI-Konfiguration, Entwicklungsassets, Paketmanifeste und Entwicklungskonfiguration gehören nicht zum ausgelieferten Theme. Der Publisher verweigert zusätzlich einen Export mit `docs/`. Für das Webroot den geprüften Export verwenden, nicht das vollständige Quellrepository. Lokale `info/attributes`-Überschreibungen werden abgelehnt; globale Attributdateien verändern diesen Export nicht. Symlinks und Submodule sind keine zulässigen Releasequellen. Ignorierte Dateien unter den Build-Quellbereichen werden abgelehnt, damit etwa eine lokale `.env` nicht versehentlich als Bild-/Fontasset gebaut wird.

Der [Export](../tools/release.mjs) vergleicht das eingelesene Manifest mit
dem Rückgabewert desselben Builds. Stimmen beispielsweise die Markenfarben
nicht mehr überein, bricht er vor der Veröffentlichung ab. Der
[Regressionstest](../tests/release.test.mjs) ändert dazu nur die Primärfarbe
in einem ansonsten gültigen Manifest. Alle Dateifingerprints bleiben gültig.

Es werden ausschliesslich die im gerade erzeugten `dist/assets.json` referenzierten Dateien und die dort ausdrücklich ausgewiesenen aktuellen `_licenses` übernommen. Jedes Asset muss eine reguläre lokale Datei mit passendem Inhaltsfingerprint sein. Pfadtraversal, Wrapper, Symlinks, fehlende Dateien, leere Lizenzen, ungültiges JSON und unvollständige Performanceverträge brechen den Export ab. Alte weiterhin im lokalen `dist/` vorhandene Hashdateien werden nicht mitgeliefert. Das ist von der absichtlichen Aufbewahrung alter Dateien bei einem laufenden Deployment zu unterscheiden.

Ab 3.2 müssen auch `mobile-navigation.js` und `mobile-navigation.css` als
vollständige Parent-Buildartefakte vorhanden sein. Der Export prüft ihre
Inhaltsfingerprints und liefert sie samt nativem Paket und Komponenten mit;
das installierte Theme benötigt weder Node noch die ausgeschlossenen
Entwicklungssourcen. Ein Childmanifest ersetzt diese Paketartefakte nicht.

Ab 3.5 gehören `yoast-analysis.js`, `content-sources.js`,
`content-sources-yoast.js` und `content-sources.css` zum vollständigen Paketbuild.
Fehlende Rolleneinträge werden im Export abgelehnt. Die Ressourcen werden nur
in ihrer gültigen Backendintegration geladen. Der native Quellencontroller und
sein Yoast-Adapter sind deshalb auch ohne semantisches Kundenmodell vollständig
im Export vorhanden. Für Git 1.8 bleibt die
saubere Exportprüfung über den [engen Legacy-Fallback](release-compatibility.md)
erhalten; ein unbekannter Gitfehler bricht weiterhin ab.

Die eigene Theme-Lizenz sowie die fünf Original-Lizenzen von Bootstrap, Font Awesome und Floating UI bleiben enthalten. Die erfassten Critical-PHP-Quellen müssen im Export denselben SHA-256-Digest wie im Build haben. `release.json` dokumentiert Commit, Theme-/Bootstrap-Version, verwendete Node-Version und SHA-256-Digests sämtlicher Nutzdateien. Die Datei inventarisiert sich selbst nicht. `.nvmrc` und `.npmrc` bleiben als Entwicklungskonfiguration aus dem Release ausgeschlossen. Ein sauberes Exportverzeichnis ist ein überprüfbares Artefakt und kein Nachweis über eine bereits erfolgte Veröffentlichung.

Git, `tar`, die dokumentierte Node-/npm-Laufzeit und die aus dem Lockfile installierten Buildabhängigkeiten sind Voraussetzungen. Eine installierte Produktionssite oder Produktionszugangsdaten werden für den Export nicht benötigt.

## Übernahme von 3.5 in vorhandene Projekte

Vor dem Merge Rootfeld, native ACF-Gruppen, eigene Quellencontroller und
Analyseadapter prüfen. Source-Conditional-Logic am gesamten Builder durch den
[Quellenvertrag](editor-sources.md) ersetzen. Keine alten Sichtbarkeitscontroller
oder Leaf-Ausschlüsse parallel übernehmen.

Ein gebundener leerer Builder darf keinen inaktiven Editor veröffentlichen.
Eine gültig gespeicherte Builderwahl bleibt auch bei verlorenem Feldprofil
verbindlich. Diese Verhaltensänderung einschliesslich leerer alter Builderseiten
im Projekt ausdrücklich prüfen. Nicht verwaltete unbekannte Altprofile behalten
ihren nativen Fallback.

Auch [SourcePublicContext](public-content-sources.md) ändert die öffentlichen
Exporte: Automatische Builderauszüge, native öffentliche REST-Inhalte und
Feedvolltext bleiben ohne gültige semantische PHP-Projektion leer. Den Callback
`skye_yoast_analysis_content` deshalb vor dem Merge anhand der tatsächlichen
Layouts prüfen und die Exportantworten abnehmen. Manuelle Auszüge, explizite
SEO-/Social-Beschreibungen und autorisierte native REST-Edit-Leser behalten
ihre nativen Verträge.

`components/page/content.php` ist jetzt der gemeinsame Dispatcher;
`components/page/native.php` enthält die reine `the_content()`-Ausgabe mit
Pagination. Eigene Overrides entsprechend ihrem tatsächlichen Zweck anpassen,
ohne den nativen Fallback wieder in den Dispatcher zurückzuführen. Danach den
kompletten Ablauf mit beidseits ungespeicherten Änderungen, visuellen Editoren,
normalem noncegebundenem Save und Reload beider Quellen abnehmen. Ein sauberer
Export oder eine bestandene VM-Suite ersetzt diesen Browser-/Speichernachweis
nicht. Einen abgelehnten Browser-Save mit AJAX-Vorprüfung und einen direkten
POST ohne diese Vorprüfung getrennt prüfen. Core kann im zweiten Fall schon
persistiert sein, bevor ACF ablehnt; der Quellenvertrag führt keine gemeinsame
Transaktion ein. Der aktuelle Prüfstand gehört in den
[Projektlern-Nachweis](project-learnings-3.5.0.md).

## Abnahme migrierter ACF-Taxonomien

Vor der Migration die betroffenen Taxonomien, Terms, Objektzuordnungen und
wertbestimmenden ACF-Felder der Quelle erfassen. Bei geänderten IDs die Zuordnung
zwischen Quelle und Ziel anhand der Taxonomie und des Slugs bestätigen oder
eine ausdrückliche Zuordnung festhalten. Dasselbe gilt für IDs in Feldwerten,
etwa für Bilder oder verknüpfte Terms.

- Mit `get_term()` die erwarteten `WP_Term`-Objekte in der Zieltaxonomie
  prüfen. Namen, Slugs und bei hierarchischen Taxonomien die zugeordneten Eltern
  vergleichen. Mit `wp_get_object_terms()` für jedes betroffene Objekt die
  vollständige Zuordnung zur Quelle abgleichen. Eine gleiche Anzahl Terms
  reicht dafür nicht aus.
- Die gespeicherten Werte und ihre ACF-Feldreferenzen einzeln prüfen. Für ein
  Feld `bild` gehören dazu der Metawert `bild` und die Referenz `_bild` auf den
  zutreffenden Zielschlüssel `field_…`. Zusammengesetzte Felder benötigen auch
  ihre gespeicherten Unterfelder und Referenzen. `get_term_meta()` liest die
  Werte nativ. Mit `metadata_exists( 'term', $term_id, $meta_key )` lässt sich
  ein fehlender Metawert von einem absichtlich gespeicherten leeren Wert
  unterscheiden. Wenn eine Migration neue ACF-Feldwerte schreibt, übergibt sie
  den tatsächlichen Ziel-Feldschlüssel an `update_field()`.
- Im Ziel in einem frischen Request nochmals mit dem installierten ACF lesen.
  `get_field()` mit dem Ziel-`WP_Term` prüft den Wert so, wie ihn der Verbraucher
  erhält, etwa als Bilddaten statt als Anhang-ID. Bei einem ACF-Taxonomiefeld
  sowohl dessen gespeicherten Wert als auch die nativen Objektzuordnungen prüfen.
  «Load Terms» kann die Auswahl aus den Zuordnungen laden und einen fehlenden
  Feldwert im Editor verdecken. Den betroffenen Termeditor öffnen und auf Stage
  einen repräsentativen Wert speichern, neu laden und in der tatsächlichen
  Ausgabe prüfen.

Skye liest über `get( $name, $term )` oder `get( $name, 'term_' . $term_id )`
den rohen Termmetawert. Die Projektabnahme prüft zusätzlich formatierte
ACF-Verbraucher und die Feldreferenzen. Die Prüfungen verwenden die nativen APIs
und halten fehlende Werte, falsche Referenzen und ungeklärte Zuordnungen je
betroffenem Term fest.

[WordPress-Term](https://developer.wordpress.org/reference/functions/get_term/) ·
[Objektzuordnungen](https://developer.wordpress.org/reference/functions/wp_get_object_terms/) ·
[Termmetadaten](https://developer.wordpress.org/reference/functions/get_term_meta/) ·
[Metawert vorhanden](https://developer.wordpress.org/reference/functions/metadata_exists/) ·
[ACF-Termfelder](https://www.advancedcustomfields.com/resources/adding-fields-taxonomy-term/) ·
[ACF-Feldreferenzen beim Schreiben](https://www.advancedcustomfields.com/resources/update_field/) ·
[ACF-Taxonomiefeld](https://www.advancedcustomfields.com/resources/taxonomy/)

Die native Skye-Testinstallation prüft Termobjekt, Zuordnung, rohe Werte und
Feldreferenz in einem frischen Prozess. Bei einer zusätzlichen lokalen Prüfung
am 22.12.2026 mit WordPress 7.1.4, PHP 8.3.37 und ACF PRO 6.8.12 las ACF einen
mit dem Ziel-Feldschlüssel gespeicherten Wert in einem neuen PHP-Prozess
formatiert aus.
Mit einer absichtlich veralteten Referenz scheiterte dieser Readback. Nach
Entfernen eines gespeicherten Taxonomiefeldwerts zeigte «Load Terms» weiterhin
die intakte Zuordnung. Der Abgleich der gespeicherten Werte erkannte die Lücke.

## Projektabnahme vor der Veröffentlichung

Für den tatsächlich eingesetzten Projektstand den Versionsbezug, die geprüften
URLs und die Ergebnisse festhalten. Je nach Integration gehören diese Abläufe
zur Abnahme:

- [PHP-FPM und Redis](performance.md#php-fpm-und-cachevergleich) mit demselben
  Stand bei beiden Cache-Zuständen messen. Die wiederhergestellte Persistenz in
  frischen Requests nachweisen. [Messwerte je Lauf](performance.md#messwerte-je-lauf)
  für Server, Datenbank, lokales Lighthouse und öffentliche Prüfdienste
  getrennt ausweisen. Zeitgrenzen mit den ungerundeten Messwerten prüfen.
- [Optionszugriffe und Datenbankabfragen](performance.md#optionszugriffe-und-datenbankabfragen)
  bei wiederholten Options- und Anhangsaufrufen getrennt erfassen.
- Bei [mehrsprachigen Seiten und Menüs](performance.md#sprachauflösung-bei-verknüpften-seiten-und-menüs)
  die erste Sprachauflösung lokalisieren. SQL einschliesslich Vorladen und
  das tatsächlich ausgelieferte Menü je Sprache vergleichen.
- [Members und Zugriffsschutz](security.md#members-bei-neuen-und-bestehenden-websites)
  anhand vorhandener Regeln und betroffener Ausgaben prüfen.
- Bei [übersetzten Archiven](seo-acceptance.md#übersetzte-archive) die
  ausgegebenen Links mit den gespeicherten Regeln und den tatsächlichen
  Antworten für öffentliche und geschützte Inhalte abgleichen.
- [Gemeinsame Social-Bilder](yoast-analysis.md#gemeinsame-uploads-bei-mehreren-sprachen)
  pro Sprache mit dem Alt-Text prüfen. Bei [übersetzten Grafiken](media.md#übersetzte-bilddateien)
  die Zuordnung der Originaldateien nach einem Austausch kontrollieren.
- Beim [Crawlervergleich](crawler-audit.md#rohtext-und-redaktioneller-vergleich)
  Abweichungen im Rohtext und die Zahl ausgenommener Felder festhalten.
  Für [gefilterte Listen](crawler-audit.md#indexierung-von-listen) die
  Indexierungsvorgaben in Header und HTML pro Route und Crawler vergleichen.
- [Gravity-Forms-Währung und Preise](forms-native-contracts.md#währung-und-preise)
  nach Neuinstallation unabhängig vom Formularimport abnehmen.
- [Verzögert geladene Suchfunktionen](performance.md#suche-mit-javascript) auf
  Layout-Verschiebungen und Bedienbarkeit per Tastatur prüfen.
- [Responsive Bildvorladung](responsive-image-preloads.md#redaktionelle-abnahme)
  nach redaktionellen Änderungen und mit der tatsächlichen Bildwahl im Browser prüfen.
- [Gestreamtes HTML](performance.md#gestreamtes-html) bei Komponenten mit
  überlagerten Medien und verzögert eintreffendem Layout prüfen.
  Bei [gestreamter Navigation](performance.md#navigation-in-gestreamtem-html)
  auch einen Schnitt innerhalb der Menüpunkte messen.
- [CSS beim ersten und erneuten Aufruf](performance.md#css-beim-ersten-und-erneuten-aufruf)
  getrennt messen. FCP, LCP und Speed Index mit Netzwerkspur und den
  betroffenen Formularzuständen abgleichen.
- Bei [lokalen Schriften](performance.md#zeichenabdeckung-lokaler-schriften)
  Zeichenbereiche und tatsächliche Schriftabrufe prüfen. Vergleiche auch
  Umbrüche und Ersatzschriften bei leerem Browsercache.
- [Gemeinsame Komponenten in Teil-Stylesheets](performance.md#gemeinsame-komponenten-in-teil-stylesheets)
  pro betroffener Route auf Positionierung und Tastaturbedienung prüfen.
- [Galerien und Bildlegenden](media.md#galerien-und-bildlegenden) auf Gesten,
  Bildabrufe und die Textgrenzen innerhalb der Komponente prüfen. Bei Tabellen
  zusätzlich mehrzeilige Überschriften und ihren Abstand zu Trennlinien messen.
- [Vorschauen mit variablen Bildlegenden](media.md#vorschauen-mit-variablen-bildlegenden)
  auf sichtbare Handlungslinks und rechtzeitige Bildanzeige beim Scrollen prüfen.
- [Vorgeladene Bilder mit Einblendung](media.md#vorgeladene-bilder-mit-einblendung)
  vom ersten sichtbaren Bild bis zum Ende des Effekts prüfen.
- [Horizontale Vorschaulisten](media.md#horizontale-vorschaulisten) auf frühe
  Bildabrufe, erreichbare Grossbilder und die Auswahlkontur nach einem Breitenwechsel prüfen.
  Bei langen Leisten die Tabstrecke bis zur nächsten Handlung messen und die
  Bildwahl mit Pfeiltasten, Eingabetaste und Leertaste prüfen.
- [Komponentenkontexte](components.md#komponenten-laden) auf reservierte
  Schlüssel prüfen. Linkbeschriftung und Ziel gemeinsam abnehmen.
- [Lokale Skriptpakete](performance.md#lokale-skripte-bündeln) auf native
  Reihenfolge und Ausführung prüfen. Bei [Zeitmessungen](performance.md#zeitmessung-und-skriptausgabe)
  die tatsächlich ausgelieferten Skripte mit einer regulären Antwort abgleichen.
  Bei [SVG-Animationen](performance.md#svg-animationen)
  zusätzlich die Layoutarbeit pro Frame messen. [Layout und Rasterung am
  Animationsende](performance.md#layout-und-rasterung-am-animationsende)
  pro betroffenem Element vergleichen.
- [Formular-CSS vor dem ersten Formular](forms-native-contracts.md#erste-formularausgabe-und-css)
  sowie [Betreff und ausgefüllte Angaben](forms-native-contracts.md#betreff-und-ausgefüllte-angaben)
  über den nativen Ablauf prüfen.
- Das [Spaltenlayout einfacher Gravity-Forms-Formulare](forms-native-contracts.md#spaltenlayout-bei-einem-feld-pro-zeile)
  pro Formular anhand von Darstellung, gespeicherten Werten und Modulabrufen abnehmen.
- [Formulare in geschlossenen Bereichen](forms-native-contracts.md#formulare-in-geschlossenen-bereichen)
  vom ersten Modulabruf bis zu Tastatur, Formularanker und Serverfehlern prüfen.
- [Vorauswahl in bedingten Feldern](forms-native-contracts.md#vorauswahl-in-bedingten-feldern)
  bei der Initialisierung, nach Feldersatz und nach manuellem Leeren prüfen.
- [Anfrageziele mit Vorbelegung](forms-native-contracts.md#anfrageziele-mit-vorbelegung)
  vom öffentlichen Anker bis zum tatsächlich ausgewählten Formular und Feld prüfen.
- [Leere Folgeseiten](components.md#leere-folgeseiten-in-gefilterten-archiven)
  und [einmalige Formularübergaben](forms-native-contracts.md#einmalige-übergabe-an-ein-formular)
  über direkte Adressen und unabhängige Navigationswege prüfen.
- [Verfügbarkeit von Anfragen](forms-native-contracts.md#verfügbarkeit-von-anfragen)
  vom Einstiegslink bis zum Hinweis auf der Zielseite abgleichen.
- [Formulargeometrie und verzögert geladene Bilder](performance.md#formulargeometrie-und-verzögert-geladene-bilder)
  bei Formularen prüfen, die während des Aufbaus vorübergehend zusammenfallen.
- [Warnungen im WP-CLI-Administrationskontext](testing-setup.md#wp-cli-im-administrationskontext)
  mit einem Kontrollaufruf und dem regulären Backend abgleichen.
- [Teilbare Auswahllisten](mobile-navigation.md#teilbare-auswahllisten) über
  alle ausgegebenen Linkwege, bei Speicherfehlern und im Chrome-Verlaufscache prüfen.
  Bei [verzögerter Initialisierung](mobile-navigation.md#initialisierung-der-auswahlliste)
  Formularposition, Tastaturzugang und Bildabrufe der leeren Ansicht prüfen.
- [Markenfarben](backend-branding.md#abnahme-auf-der-website-und-in-wordpress)
  mit dem ausgelieferten CSS vergleichen. Login, Passwort-Hilfe und
  Werkzeugleiste mit Tastaturfokus prüfen.
- [Navigation](mobile-navigation.md#navigation-beim-ändern-der-ansichtsbreite) und
  [Dateiauswahl](forms-native-contracts.md#dateiauswahl-nach-einem-breitenwechsel)
  nach dem Verkleinern und Vergrössern im selben Tab prüfen. Bei einer
  [Formularvorschau ohne Upload](forms-native-contracts.md#formularvorschau-ohne-upload)
  das nachträglich erzeugte Dateifeld auf Zeigerzugriff und Fokus testen.
- [PDF-Schriften](pdf-fonts.md) im tatsächlich ausgelieferten Download prüfen,
  falls das Projekt PDFs erzeugt.

## Prüfprogramme

```sh
SKYE_BUILD_NODE=/absoluter/pfad/node14 /absoluter/pfad/node24 --test tests/release.test.mjs
export SKYE_SITE_ROOT="$PWD/.git/runtime/site/wordpress"
SKYE_WORDPRESS_CORE="$SKYE_SITE_ROOT" php tools/testing/run.php
```

Der Node-24-Testprozess startet den tatsächlichen Node-14-Compiler über `SKYE_BUILD_NODE`; diese Trennung gilt auch für `tests/build.test.mjs`. Der einfache Loaderlauf `npm run test:performance` funktioniert direkt mit Node 14. Die Release-Regression arbeitet mit einem Wegwerf-Gitrepository und dem tatsächlichen Build-/Exportcode. Sie prüft aktuelle Lizenzdateien und unveränderte Manifestbytes, den Ausschluss alter Ausgaben und Entwicklungsdateien, Dirty-/Ignored-Quellen, lokale Exportüberschreibungen, vorhandene beziehungsweise unsichere Ziele, beschädigte Dateien, Symlinks und fehlende oder ungültige Manifestdaten.

Richte zuerst die [isolierte WordPress-Installation](testing-setup.md) ein. Für den [Projektstarter](project-start.md) verwendet der PHP-Test Git und den vorhandenen Composer-Parser. Er erzeugt einen lokalen annotierten Tag und prüft das neue Projekt sowie abgewiesene Quellen in einem temporären Verzeichnis.

Der PHP-Runner führt jeden ausdrücklich klassifizierten Regressionseinstieg in einem frischen PHP-Prozess aus. ACF-Anwesenheit und -Abwesenheit sind eigene Core-Testfälle. Neue unklassifizierte PHP-Dateien unter `tests/` führen zum Fehler, statt stillschweigend nicht ausgeführt zu werden. Fixtures, der lokale Serverrouter und Programme für die echte Wegwerf-Site sind ausdrücklich aus diesem Standalone-Runner ausgeschlossen; die CI führt die Siteprüfungen separat aus. Ein fehlgeschlagener Prozess ergibt einen fehlgeschlagenen Gesamtlauf. Einzelprotokolle liegen unter `.git/runtime/php-tests/`; `SKYE_TEST_LOG_DIR` kann einen anderen lokalen Protokoll-Elternordner vorgeben.

## CI-Verträge

`.github/workflows/quality.yml` beschreibt folgende unabhängige Nachweise:

- Der Assetjob installiert den npm-6-Lockfile-Stand mit Node `14.21.3` und npm `6.14.18`, strikter Engineprüfung und deaktivierten Installationsskripten. Der normale Build und der Releaseexport laufen tatsächlich unter Node 14. Die modernen `node:test`-Harnesses laufen separat mit Node `24.22.2` und starten ihre Compilerprozesse über `SKYE_BUILD_NODE`. Die gebauten Assets werden unverändert an PHP- und Browserjobs übergeben.
- Ein zusätzlicher Job prüft Build und Watch im originalen CentOS-7.9-Userland mit glibc 2.17. Checkout und JavaScript-Actions laufen auf dem Ubuntu-Host; im Container wird ausschliesslich das offizielle Node-14.21.3-Linux-x64-Archiv ausgeführt. Image und Archiv sind an feste Digests gebunden. Die Prüfung installiert den Graph frisch mit npm 6 und testet echte Buildfehler, Wiederaufnahme, neue Dateien, PHP-Quellenänderungen und SIGTERM während eines Builds. Weder Host-`node_modules` noch Systembibliotheksänderungen ersetzen diesen Lauf. Der Container teilt den Hostkernel; eine CentOS-3.10-Kernelprüfung wird nicht behauptet.
- Die vier PHP-Jobs kombinieren WordPress `6.8.12` mit PHP `8.3` und `8.4` sowie WordPress `7.2` mit PHP `8.3` und `8.5`. Sie installieren die gelockten Qualitätswerkzeuge mit Composer `2.11.1`, auditieren sie und prüfen Architektur, Dokumentation, Formatierung, Syntax, Standalone-Regressionsprozesse und die tatsächliche Wegwerf-Site. Der tatsächliche Footer wird mit einem über Core registrierten Widget sowie einer leeren Sidebar geprüft, ohne Widgetoptionen zu speichern. Die Originalerweiterung Classic Editor wird separat installiert und in zwei frischen Site-Prüfphasen zusätzlich aktiviert.
- Dieselben vier PHP-Jobs führen nach dem Fixture-Setup zusätzlich die [native Updatewächter-Suite](../tools/update-guard/README.md) aus. Der offizielle WP-CLI-PHAR `2.12.0` wird aus dem festen Releasepfad geladen und vor Ausführung gegen SHA-256 `ce34ddd838f7351d6759068d09793f26755463b4a4610a5a5c0a97b68220d85c` geprüft. `SKYE_SITE_ROOT` bleibt bei der vorhandenen `.git/runtime/site/wordpress`-Fixture; `SKYE_WP_CLI` zeigt separat auf `.git/runtime/wp-cli-2.12.0.phar`. Ein Download-, Digest- oder Testfehler lässt den Job fehlschlagen. Das vollständige native Protokoll liegt im bestehenden eng begrenzten PHP-Artefakt; eine zusätzliche begrenzte Fehlerannotation verwendet den vorhandenen gemeinsamen Serializer. Die Anzahl von neun Jobs und die bestehende Core-/PHP-Matrix ändern sich nicht.
- Drei Browser-Jobs prüfen WordPress 7.2 mit Chromium, Firefox und WebKit unter Linux. Ein Eintrag im PHP-Diagnoseprotokoll der isolierten Browserinstallation führt zum Fehler. Playwright `1.64.1` und sein gleich versioniertes `playwright-core` werden ausschliesslich als isoliertes CI-Werkzeug installiert. Der Router startet nur auf Loopback; die Browserprüfungen blockieren externe Requests. Nach dem normalen Seitenlauf prüft jede Engine ohne optionalen Ausschluss auch den positiven Critical-CSS-Pfad: verzögertes vollständiges CSS, stabile Geometrie und Typografie, einzelne native Übertragung, spätes Opt-out und den Fallback ohne JavaScript. Der Test installiert seine eigene exklusive MU-Fixture nur in der lokalen Wegwerf-Site und entfernt die unveränderte Datei im Abschlussblock. Ein vorhandenes Plugin wird niemals überschrieben. Die Serverprozesse werden auch bei Testfehlern beendet; normale und Critical-Screenshots liegen in getrennten Engine-Verzeichnissen.

Vergleiche bei einem Wechsel der [WordPress-Version](testing-setup.md#geprüfte-quellen-und-nachweise) die PHP-Matrix mit der [Kompatibilitätstabelle](https://make.wordpress.org/core/handbook/references/php-compatibility-and-wordpress-versions/). Alle vier Kombinationen führen den Menütest ohne Sprachplugin aus. Die beiden Jobs unter PHP 8.3 prüfen zusätzlich auf einer separaten Installation die [Sprachauflösung mit Polylang](testing-setup.md#wordpress-mit-polylang).

Die beiden Uploads für PHP- und Browsernachweise aktivieren `include-hidden-files` ausdrücklich, da GitHub auch normale Dateien unter `.git/` als versteckt behandelt. Ihre Pfade bleiben auf die genannten Prüfprotokolle, Ergebnisdateien und Screenshots beschränkt; Datenbanken, lokale WordPress-Konfiguration und das übrige Git-Verzeichnis werden nicht hochgeladen.

Coverage-Erweiterungen werden nicht installiert, da diese Tests keine Coverage-Berichte erzeugen. Überholte Prüfläufe derselben Workflow-/Event-/Ref-Kombination werden abgebrochen; andere Branches und Ereignistypen bleiben getrennt. `contents: read` und Checkout ohne gespeicherte Zugangsdaten reichen aus. Der Workflow enthält keinen Deployment- oder Schreibschritt zu einem Produktivsystem. Testfehler werden nicht über `continue-on-error`, dynamische Ausschlussfilter oder fehlende optionale Dateien verborgen.

Die Action-Versionen wurden am 03.11.2026 gegen die offiziellen Release-/Tagobjekte geprüft und auf Commit-SHAs festgelegt: Checkout `v7.0.1`, Setup Node `v7.1.0`, Upload Artifact `v7.0.2`, Download Artifact `v8.0.2` und Setup PHP `2.40.0`. Die Kommentare im Workflow nennen die lesbaren Versionen. Composer-/Playwright-Versionen wurden ebenfalls an ihren offiziellen Anbieterquellen geprüft. Ein geänderter Pin erfordert eine erneute Integrationsprüfung.

Diese Datei beschreibt die konfigurierten CI-Verträge. Ein lokal erfolgreicher Lauf ist kein tatsächlich erfolgter GitHub-Actions-Lauf. Chromium ist kein Edge-Nachweis, WebKit kein echter Safari-/iOS-Nachweis; Linux-Prüfungen ersetzen keine macOS-/Windows-/Touch-Geräteabnahme. Betriebssystem, Engine, reale Version und offene Geräteprüfungen gehören in den abschliessenden Testnachweis.

## Primärquellen

- [Git-Export und Attribute](https://git-scm.com/docs/git-archive): committierte Exportgrenze und Archive ohne Arbeitskopiedateien.
- [GitHub Checkout](https://github.com/actions/checkout), [Setup Node](https://github.com/actions/setup-node), [Upload Artifact](https://github.com/actions/upload-artifact), [Download Artifact](https://github.com/actions/download-artifact): offizielle Action-Eingaben und Releases.
- [Setup PHP](https://github.com/shivammathur/setup-php): PHP-/Extension-/Toolmatrix und `coverage: none`.
- [PHP-Unterstützung](https://www.php.net/supported-versions.php): Runtime-Unterstützung und dokumentierte Grenzen.
- [WordPress-/PHP-Kompatibilität](https://make.wordpress.org/core/handbook/references/php-compatibility-and-wordpress-versions/): offiziell unterstützte Versionspaare, geprüft am 04.11.2026.
- [Offizielles Node-Distributionsverzeichnis](https://nodejs.org/dist/index.json): geprüfter Node-24-Patchstand `24.22.2` vom 27.10.2026.
- [Composer-Versionen](https://getcomposer.org/versions), [Playwright](https://github.com/microsoft/playwright): Quellen der separat gepinnten Prüfwerkzeuge.
