# Native Formulare ab Skye 3.3

`FormControls` ergänzt ausschliesslich Darstellungsklassen an den vom Anbieter gerenderten sichtbaren Controls. Native GF-Honeypotfelder bleiben bytegleich. Die Submit-/Weiter-/Zurück-Adapter erkennen tatsächliche `button`- bzw. Input-Submitter; ein daneben ausgegebenes Hidden-Feld, eine Anti-Spam-Textarea oder ein Script erhält keine Buttonklassen. Formularzustand, Werte, Namen, Aktionen, Nonces und Zugänglichkeitsattribute bleiben beim Anbieter.

Skye ersetzt keine Gravity-Forms-Validierung und ergänzt keine eigenen Honeypot- oder Versionswerte. Akismets native Whole-form-Injektion mit versteckten Controls und JavaScript wird nicht umgeschrieben. Eine Entscheidung über deren technische Datenübermittlung gehört zur tatsächlichen Formular-/Providerkonfiguration und zur projektspezifischen Datenschutzerklärung.

## Vollständige Auslieferung als Fallback

Die bestehenden GF-Basic-/Theme-Styles bleiben vollständige native Ressourcen. Der bereits vorhandene Sonderfall für eine nachweislich leere Theme-Components-Datei erhält deren native Abhängigkeiten und Inline-CSS; er gilt nicht für Basic oder Honeypot-Styles. Formulare mit aktiviertem Honeypot, reicheren Feldern, Add-ons oder eigener Initialisierung behalten ihre normale vollständige Blocking-Auslieferung.

Zusätzlich prüft `CriticalStyles` die globalen, formularbezogenen und feldbezogenen nativen Render-Hooks. Nur Skyes eigene Klassenadapter und sein bekannter Readiness-Wrapper sind innerhalb des begrenzten einfachen Formularvertrags zulässig. Weitere Whole-form-, Field-, Button- oder Post-render-Produzenten behalten die native Auslieferung. Dazu zählt auch eine native Anti-Spam-Injektion; sie wird nicht als unbekannter Code ausgeführt, entfernt oder durch eine optimierte Kopie ersetzt. Es gibt keine Akismet-Versionstabelle oder Formular-ID-Liste.

Die Prüfung verwendet die bereits vorhandene Enqueue-Konfiguration und öffentliche `WP_Hook`-Registrierungen. Sie erzeugt keine zusätzlichen Formularabfragen und ruft keinen Producer zur Probe auf. Vor der Head-Ausgabe erfolgt eine erneute Prüfung, damit nach dem Provider-Enqueue ergänzte Hooks den ungedruckten Opt-in widerrufen können. Erst nach bereits gedrucktem Head eingeführte Layout-/Script-Erweiterungen können nicht rückwirkend vorhergesagt werden; ein Projekt muss solche Erzeuger in seinem gesamten First-viewport-Vertrag berücksichtigen.

## Quellregressionen

Lokal mit PHP 8.3.26 und den unveränderten Core-Quellen 7.1.4 sowie 6.8.12 geprüft:

| Programm | Assertions je Core | Tatsächlicher Umfang |
| --- | ---: | --- |
| `tests/performance-form-controls.php` | 129 | Echte WP-Hooks und HTML-Parser; sichtbare Controls, native HP-Form, benachbarte Sicherheitsfelder/Scripts, Submitter, Admin-/AJAX-Kontexte |
| `tests/performance-critical.php` | 54 | Native Register/Hookidentitäten; zusätzliche globale/formular-/feldbezogene Producer, geänderte Arity, kein Probeaufruf, spätes Pre-head-Opt-out und vollständige GF-Styles |
| `tests/performance-empty-style.php` | 51 | Vollständige Basic-/Theme-Abhängigkeiten, leere Aliasgrenze, unbekannte Quellen und private Kontexte |
| `tests/performance-strategies.php` | 46 | Native Scriptstrategien, Inline-Abhängigkeiten und unveränderter Provider-Fallback |

Alle acht Prozesse und damit 560 Assertions bestehen. Dieselbe Matrix wurde zusätzlich mit nativem PHP 8.3.36 auf CentOS 7.9 gegen beide Core-Stände und den frisch gebauten Assets ausgeführt: nochmals 560 Assertions ohne Fehler. Der [Quellnachweis](evidence/forms-native-contracts-3.3.0.json) enthält tatsächliche Ausgaben und Quellhashes. Architektur-/Vertragsprüfung: 98 Dateien ohne Befund; Formatter-Dry-run aller sechs geänderten Implementierungs-/Regressionsdateien: keine Änderung vorgeschlagen.

Diese Programme laden weder eine installierte GF-/Akismet-Integration noch eine Website-Datenbank. Ihre kontrollierten Providergrenzen sind **keine native WEBFORM- oder Browserabnahme**. Der gemeinsame Build erzeugte mit dem vorhandenen identischen Dependency-Lockgraph unter Node 14.21.3/CentOS 7.9 und lokalem Node 24.22.2 alle 26 Ausgaben samt Manifest bytegleich; [Buildbeleg](evidence/native-build-3.3.0.json). Keine Buildabhängigkeit wurde neu installiert und kein Systempaket verändert. Die separate private SQLite-Testbibliothek der Medienmatrix ist in deren Nachweis dokumentiert. Dies ist ein privater Buildnachweis, kein geprüfter Releaseexport oder Kundenrollout.

```sh
SKYE_WORDPRESS_CORE=/absolute/official/wordpress php tests/performance-form-controls.php
SKYE_WORDPRESS_CORE=/absolute/official/wordpress php tests/performance-critical.php
SKYE_WORDPRESS_CORE=/absolute/official/wordpress php tests/performance-empty-style.php
SKYE_WORDPRESS_CORE=/absolute/official/wordpress php tests/performance-strategies.php
```

## Native Integration pro Projekt

Mit den eingesetzten Originalplugins den nativen Browserweg für ungültige und
gültige Anfragen prüfen. Dazu die tatsächlich gesendeten Controls des Formulars
prüfen. Der umgebende Wrapper kann auch Controls enthalten, die diesem Formular
nicht zugeordnet sind. Die native Scriptinitialisierung muss ihre ursprünglichen
signierten Zustands-, Versions- und Anti-Spam-Werte erzeugen. Für den Test keine
fehlenden Werte in PHP nachbauen und keine Honeypot- oder Spamprüfung lockern.

Für `GFAPI::submit_form()` den sechsten Parameter ausdrücklich auf
`GFFormDisplay::SUBMISSION_INITIATED_BY_WEBFORM` setzen. Im API-Standardkontext
können zusätzliche WEBFORM-Anti-Spamprüfungen entfallen. Jeden Fall in einem
frischen PHP-Prozess oder einem eigenen HTTP-Request ausführen, auch wenn zwei
Fälle dasselbe Formular verwenden. Gravity Forms kann Feldobjekte und deren
Validierungszustand im selben Request wiederverwenden. Für ein Pflichtfeld den
leeren und den gültigen Wert getrennt prüfen. Der erste Fall muss den Feldfehler
liefern und ohne Eintrag bleiben. Der zweite muss die erwartete Bestätigung
liefern. Den gespeicherten Wert in einem weiteren frischen Request über die
native API zurücklesen.

In privaten Fixtures Mail, ausgehenden HTTP-Verkehr und weitere Zielsysteme vor
der Übermittlung absichern. Eine synthetische Spam-Entscheidung prüft den
nativen Umgang mit dem Ergebnis. Die reale Klassifikation eines externen
Providers braucht einen eigenen Nachweis. In Tests mit Transaktionen bereits das
GET-Rendering zur Transaktion zählen, weil es Formular-Aufrufzähler schreiben kann.

Für reale Abnahmen Fehlerzusammenfassung/Fokus, gültige Bestätigung, native AJAX-/Postback-Wege, Tastatur, schmale Ansichten, echte No-JS-Ersatzwege und alle beabsichtigten Provider prüfen. Testeinträge eindeutig kennzeichnen und wiederherstellbar entfernen. Die hier beschriebenen Quelltests behaupten keine solche Geräte-/Browserabdeckung und lösen keine produktiven Nachrichten aus.

### Erste Formularausgabe und CSS

Wenn ein Projekt registrierte Formularstyles aus dem Head verlagert, gib die
vollständigen Originalstyles samt Abhängigkeiten und zugehörigem Inline-CSS
serverseitig vor dem ersten tatsächlich gerenderten Formular aus. Verwende
die nativen WordPress-Handles. Behalte für unbekannte Einbettungen die normale
Ausgabe im Head bei. Prüfe auch Formulare in verschachtelten Templates, etwa
das native Kommentarformular. Im ausgelieferten HTML gehören die Styles vor
das erste Formular, das sie benötigt. Die Browseransicht muss auch ohne
JavaScript die Styles und den vorgesehenen Ersatzweg erhalten.
[WordPress-Stylesheet-Ausgabe](https://developer.wordpress.org/reference/functions/wp_print_styles/).

Vergleiche bei [leerem und wiederverwendetem Browsercache](performance.md#css-beim-ersten-und-erneuten-aufruf)
die tatsächlichen CSS-Abrufe, Schrift, Feldgeometrie und Tastaturfokus. Halte
die CSS-Antwort für einen separaten Lauf zurück und prüfe, ob sich das Formular
beim Laden der Styles verschiebt. Löse im normalen Browserweg einen Feldfehler
aus, korrigiere ihn und sende erneut ab. Bei Formularen mit Datei-Upload eine
Testdatei bereits vor dem Feldfehler auswählen und nach der Korrektur den
nativen Upload-Ablauf prüfen. Kontrolliere den gespeicherten Dateiwert und
die zugehörige Datei im gültigen Testeintrag.
[Datei-Upload in Gravity Forms](https://docs.gravityforms.com/file-upload/).

### Dateiauswahl nach einem Breitenwechsel

Prüfe bei Mehrdatei-Uploads mit Plupload zuerst den direkten schmalen Einstieg.
Verkleinere danach die fertig geladene breite Seite im selben Tab und
vergrössere sie wieder. Vergleiche bei jeder Breite die Lage und Breite des
tatsächlichen `input[type="file"]` mit dem sichtbaren Auswahlknopf. Das transparente
Feld kann nach dem Breitenwechsel rechts neben dem Knopf liegen, obwohl
beide beim direkten schmalen Einstieg richtig positioniert waren.

Öffne den nativen Dateidialog per Mausklick und mit Enter vom fokussierten
Knopf aus. Brich beide Dialoge ohne Dateiauswahl ab und prüfe den Fokus
danach. Leite eine allfällige Positionskorrektur aus der betroffenen
Projekteinbettung ab. [Datei-Upload in Gravity Forms](https://docs.gravityforms.com/file-upload/).

### Formularvorschau ohne Upload

Zeigt ein Projekt einen echten Formularentwurf nur zur Ansicht, muss es
Uploads und das Absenden auch serverseitig ausschliessen. Kennzeichne die
Vorschau sichtbar ausserhalb der gesperrten Fläche. Setze
[`inert`](https://html.spec.whatwg.org/multipage/interaction.html#the-inert-attribute)
in dieser Ansicht auf die gemeinsame Hülle des
[Dateifelds](https://docs.gravityforms.com/file-upload/).
Plupload kann das native Eingabefeld nach der Initialisierung neben der
sichtbaren Ablagefläche einfügen. Dann reicht eine Sperre am Knopf allein
nicht aus.

Prüfe nach der Initialisierung und nach einem Breitenwechsel, ob das echte
`input[type="file"]` innerhalb der gesperrten Hülle liegt. Teste mit
`document.elementFromPoint()` die Fläche über dem Knopf und neben der
Ablagefläche. Das Feld darf weder Zeigerziel sein noch per Tab oder
`focus()` den Fokus erhalten. Kontrolliere auch den Dateidialog und die
Netzwerkanfragen. Ohne JavaScript muss die Vorschau ebenfalls gesperrt bleiben.
Öffne im regulären Formular zum Gegencheck den nativen Dialog mit Maus und
Tastatur und brich ihn jeweils ab. Die Bedienung dort übernimmt Gravity Forms.

### Formulare in geschlossenen Bereichen

Ein echtes `details` kann geschlossen sein, obwohl ein Element darin einen
`offsetParent` hat. Bei Gravity Forms 3.3.0 prüft der native Rendercode einen
Messknoten neben dem Formular-Wrapper. Je nach Layout kann deshalb der
Zeichenzähler schon vor dem Öffnen laden. Formulare mit Zeichenlimit bleiben
bei Skyes vollständiger nativer Auslieferung.
[CSSOM View zu `offsetParent`](https://drafts.csswg.org/cssom-view/#dom-htmlelement-offsetparent) ·
[Zeichenlimit für Absatzfelder](https://docs.gravityforms.com/paragraph-text/).

Falls der Fehler auftritt, begrenze die Korrektur auf die betroffene
Projektkomponente. Eine temporäre Klasse kann bei anfangs geschlossenem
Bereich die direkten Kinder ausser `summary` ausblenden. Beschränke die
CSS-Regel mit `:not([open])` auf den geschlossenen Zustand, damit `summary`
den Inhalt auch ohne JavaScript öffnen kann. Der Messknoten muss mit
ausgeblendet sein. Entferne die Klasse beim ersten Öffnen, damit der native
Beobachter die Änderung an `class` erfassen kann. Danach verwaltet `details`
das Auf- und Zuklappen. Bei einem Server-Postback mit Feldfehlern liefert das
Projekt den betroffenen Bereich offen aus.
[Natives `details`](https://html.spec.whatwg.org/multipage/interactive-elements.html#the-details-element) ·
[Gravity-Forms-Render-Hook](https://docs.gravityforms.com/gform_post_render_script/).

Prüfe jede betroffene Route mit dem installierten Originalplugin:

- Starte pro Fall mit einem frischen Browserkontext. Erfasse Start, Abschluss
  und Fehler der tatsächlichen Modulabrufe ab Navigation. Warte, bis die
  regulären Gravity-Forms-Skripte geladen sind. Das Zählermodul darf bei
  geschlossenem Bereich noch nicht angefordert sein. Wechsle in einem eigenen
  Lauf rasch auf eine andere Seite, ohne vorher zu öffnen. Ein weiteres
  Formular mit Zeichenlimit kann dasselbe Modul laden und muss beim Vergleich
  berücksichtigt werden.
- Öffne `summary` per Tastatur, wechsle ins Textfeld und tippe einen
  bekannten Wert. Prüfe den Modulabruf nach dem Öffnen und den angezeigten
  Zeichenzähler. Schliesse und öffne erneut. Wert und Zähler sollen erhalten
  bleiben. Prüfe mit einer weiteren Eingabe, dass genau ein Zähler reagiert.
- Löse im normalen Übermittlungsweg einen serverseitigen Feldfehler aus.
  Prüfe den offenen Bereich, Fehlerhinweis, Fokus und den erhaltenen
  Text. Korrigiere den Fehler und prüfe die native Bestätigung. Bei AJAX
  auch die Fehlerausgabe nach dem tatsächlichen Austausch des Formulars prüfen.
- Prüfe einen frischen Direktaufruf und einen Link auf derselben Seite mit
  dem exakten, im HTML gerenderten Formularanker. Das richtige Formular
  muss sichtbar und erreichbar sein. Falls das Projekt einen Fragment-Handler
  braucht, löse die vollständige ID auf und prüfe, dass das Ziel zu diesem
  Formular gehört. Eine fremde ID mit demselben Präfix darf den Bereich nicht
  öffnen. Prüfe ohne JavaScript das native Aufklappen per Tastatur sowie den
  unterstützten Postback oder den vorgesehenen Ersatzweg.
  [Gravity-Forms-Formularanker](https://docs.gravityforms.com/gform_confirmation_anchor/) ·
  [HTML-Fragmente und Scrollen](https://html.spec.whatwg.org/multipage/browsing-the-web.html#scroll-to-the-fragment).

Lokale Stichprobe mit WordPress 7.1.4 und Gravity Forms 3.3.0 in Chromium 156
und Firefox 157. Ohne die begrenzte CSS-Regel wurde das Zählermodul bereits
beim geschlossenen Bereich geladen. Mit der Regel blieb der Abruf bis zum
Öffnen aus, auch beim frühen Seitenwechsel. Direktlinks, erhaltene Eingaben
beim Wiederöffnen und der native Postback mit Feldfehler, Korrektur und
Bestätigung wurden mit einem Testformular geprüft. Mit und ohne JavaScript
blieb der eingegebene Text bis zum gespeicherten Testeintrag erhalten.
`tests/performance-critical.php` prüft zusätzlich mit WordPress 6.8.12 und
7.1.4, dass ein Feld mit Zeichenlimit bei der nativen Auslieferung bleibt.
AJAX und andere Projektlayouts brauchen ihren eigenen Browserlauf.

### Betreff und ausgefüllte Angaben

Wenn eine Anfrageart steuert, welche Angaben angezeigt werden, binde die
native bedingte Logik an einen stabilen Auswahlwert dieses Formularfelds.
Der frei bearbeitbare Betreff, übersetzte Labels und Überschriften bleiben
von der Sichtbarkeit getrennt. Prüfe Empfängerregeln und Berechtigungen
eigenständig. [Bedingte Felder in Gravity Forms](https://docs.gravityforms.com/enable-conditional-logic/).

Fülle im Browser die abhängigen Angaben aus, ändere den Betreff und löse
einen Feldfehler aus. Prüfe, dass die Angaben bis zur Korrektur sichtbar
und befüllt bleiben. Sende den gültigen Testfall ab und lies den gespeicherten
Betreff und die Angaben in einem frischen Request zurück. Prüfe in der
isolierten Testumgebung am nativen Filter `gform_pre_send_email` pro erwarteter
Benachrichtigung Empfänger, aufgelösten Betreff und Nachricht gegen den Eintrag.
Ordne die Beobachtung Formular-, Eintrags- und Benachrichtigungs-ID zu und
blockiere den Versand mit `abort_email`. Für den fehlgeschlagenen Versuch darf
keine Übermittlungsbenachrichtigung entstehen.
[Gravity Forms vor der Mailzustellung](https://docs.gravityforms.com/gform_pre_send_email/).

### Verfügbarkeit von Anfragen

Leite Einstiegslink und Hinweis beim Formular aus demselben öffentlichen
Status des konkreten Datensatzes ab. Ermittle ihn auf der Zielseite erneut,
damit auch direkt aufgerufene oder ältere Links den aktuellen Stand zeigen.
Für fehlende, unbekannte oder nicht mehr öffentlich zugängliche Datensätze
gilt der vorgesehene Ersatzweg. Sichtbare Bezeichnungen bleiben von der
geprüften Datensatz-ID und dem internen Bezug der Benachrichtigung getrennt.

Ändere den Status eines Testdatensatzes und prüfe Einstiegslink und
Formularhinweis zusammen. Rufe dazu auch einen alten Link und die Zielseite
direkt auf. Entferne statische Platzhalter, die dem aktuellen Stand
widersprechen. Falls das Formular den Datensatz referenziert, gleiche
Testeintrag und abgefangene Benachrichtigung mit derselben geprüften ID ab.

### Vorauswahl in bedingten Feldern

Steht der Wert beim Rendern fest, nutze die dynamische Feldbefüllung von
Gravity Forms. Prüfe bei gecachten Seiten, dass der konkrete Formularaufruf
seinen eigenen Kontext erhält. Für eine Vorauswahl, die erst im Browser
möglich ist, binde die Projektlogik an das konkrete Formular und Feld.
[Dynamische Feldbefüllung](https://docs.gravityforms.com/using-dynamic-population/).

Gleiche den Feldzustand bei `gform/post_render` und `gform/post_init` ab.
Ein bedingtes Feld kann bereits im DOM stehen und noch verborgen sein.
Ermittle unmittelbar vor dem Setzen das aktuelle Feld im richtigen Formular.
Es muss sichtbar und bedienbar sein. Wird es erst durch eine spätere
Benutzereingabe eingeblendet, prüfe es auch nach der betroffenen nativen
Feldaktion. Wiederholte Ereignisse dürfen dieselbe Auswahl nur einmal setzen.
[Render-Ereignis](https://docs.gravityforms.com/gform-post_render/) ·
[Initialisierungsereignis](https://docs.gravityforms.com/gform-post_init/) ·
[Abschluss einer bedingten Feldaktion](https://docs.gravityforms.com/gform-conditional_logic-field_action-end/).

Verwende einen stabilen Optionswert. Er muss im aktuellen Feld genau einmal
vorkommen und anwählbar sein. Übersetzte oder geänderte Beschriftungen ändern
die Zuordnung nicht. Deaktivierte Optionen und Optionsgruppen, doppelte
Werte und der leere Platzhalter bleiben von der automatischen Auswahl
ausgenommen. Erhalte vorhandene native Werte und manuelle Entscheidungen.
Auch die bewusste Rückkehr zum leeren Platzhalter zählt. Dieser Zustand
gehört zur laufenden Formularinstanz und muss einen Austausch des Feldes
überstehen. [HTML-Auswahlfelder](https://html.spec.whatwg.org/multipage/form-elements.html#the-select-element).

Pro betroffenem Projektformular im echten Browser prüfen:

- Bei beiden Ereignissen Feldidentität, Sichtbarkeit und Bedienbarkeit
  aufzeichnen. Ein verborgenes oder deaktiviertes Feld bleibt unverändert.
  Sobald das Feld tatsächlich bedienbar ist, muss der eindeutige Wert
  erscheinen. Ein gleich aufgebautes fremdes Formular bleibt unabhängig.
- Einen Feldersatz, geänderte Beschriftungen sowie fehlende, doppelte und
  deaktivierte Optionen abdecken. Manuell eine andere Option wählen, wieder
  leeren und das Feld erneut rendern lassen. Prüfen, dass der Platzhalter
  ausgewählt bleibt.
- Einen Fehler und seine Korrektur im tatsächlich eingesetzten
  Übermittlungsweg auslösen. Die gesendeten Formulardaten und den
  gespeicherten Testeintrag gegen die sichtbare Auswahl prüfen. Den
  vorgesehenen Kontaktweg mit deaktiviertem JavaScript aufrufen.

Wenn die Vorauswahl aus einer [teilbaren Auswahlliste](mobile-navigation.md#teilbare-auswahllisten)
kommt, prüfe die Formularwerte auch nach Speicherfehlern und
Verlaufsnavigation.

In der lokalen Stichprobe mit WordPress 7.1.4 und Gravity Forms 3.3.0
war das Auswahlfeld in Chromium 156 und Firefox 157 bei beiden Ereignissen
bereits im DOM und noch unsichtbar. Im nächsten Frame war es bedienbar.
Bei einem späteren Neuaufbau muss das Projekt die aktuellen Regeln und
Optionen erneut prüfen. Skyes Quelltests sichern den unveränderten nativen
Initialisierer und das native Optionsmarkup ab.

### Anfrageziele mit Vorbelegung

Prüfe vor der Ausgabe eines Links mit Vorbelegung, ob die Zielseite
veröffentlicht und öffentlich erreichbar ist. Der Anker muss zur
tatsächlich gerenderten aktiven Baukastenzeile führen. Lies die für diese
Zeile gespeicherte Formularauswahl. Das ausgewählte Formular muss aktiv und
ausserhalb des Papierkorbs sein. Prüfe, ob es ein sichtbares, bearbeitbares
Feld mit aktivierter dynamischer Befüllung und passendem Parameternamen
eindeutig ausgibt. Fehlt eine dieser Voraussetzungen, etwa nach einem
Formularwechsel, verlinke den allgemeinen Kontakt ohne den veralteten
Anker oder Parameter. Der öffentliche Parameter dient ausschliesslich der
Vorbelegung. Die Empfänger leitet das Projekt aus seiner eigenen geprüften
Konfiguration ab.
[Dynamische Feldbefüllung](https://docs.gravityforms.com/using-dynamic-population/).

Prüfe den Formularstatus am vollständigen Ergebnis von `GFAPI::get_form()`.
Gravity Forms 3.3.0 setzt `is_active` und `is_trash` nach dem Filter
`gform_form_post_get_meta` aus dem nativen Formulardatensatz. Eine
Statussimulation allein auf diesem Filter kann deshalb wieder überschrieben
werden. Decke aktive, inaktive, im Papierkorb liegende und fehlende
Formulare an der vollständigen API-Rückgabe ab.
[Formulare über GFAPI lesen](https://docs.gravityforms.com/getting-forms-with-the-gfapi/) ·
[Filter für Formularmetadaten](https://docs.gravityforms.com/gform_form_post_get_meta/).

Prüfe in WordPress separat, welche Formular-ID der Baukasten tatsächlich
gespeichert hat und ob der erwartete Anker noch sichtbar ist. Wechsle das
Formular und das Zielfeld in der Testumgebung. Öffne den erzeugten Link mit
und ohne JavaScript. Kontrolliere jeweils den sichtbaren Feldwert, die
Bearbeitbarkeit und den vorgesehenen Rückfall nach einem Wechsel. Vergleiche
bei einem Testversand die abgefangenen Empfänger mit der geprüften
Formularkonfiguration, auch bei verändertem URL-Parameter.

Die lokale Gegenprobe mit dem unveränderten Gravity Forms 3.3.0 auf
WordPress 7.1.4 las ein synthetisches Formular aktiv, inaktiv und im
Papierkorb getrennt ein. Das vollständige API-Ergebnis lieferte jeweils
den gespeicherten Status, obwohl der Metadatenfilter andere Werte gesetzt
hatte. Nach der Löschung lieferte der Aufruf `false`.

### Einmalige Übergabe an ein Formular

Wenn ein Projekt eine Auswahl einmalig an ein Formular übergibt, setze
den Wert in einem eigenen regulären Eingabefeld. So kann der Browser
eine nachträgliche Benutzereingabe beim Neuladen selbst wiederherstellen.
Prüfe den tatsächlich gesendeten Formularwert.

Ändere den übernommenen Wert und lade die Seite neu. Prüfe den aktuellen
Feldwert im Browser. Öffne das Formular danach im selben Tab über
einen unabhängigen Navigationsweg mit einem neuen Verlaufseintrag.
Dort wird keine alte Übergabe mehr eingesetzt. Das Feld zeigt seinen
regulären Ausgangswert. Ein beim Neuladen wiederhergestellter Wert
allein zeigt nicht, ob die Übergabe erneut ausgeführt wurde.
[Wiederhergestellter Zustand beim Navigieren](https://html.spec.whatwg.org/multipage/browsing-the-web.html#persisted-history-entry-state).

### Währung und Preise

Nach einer Gravity-Forms-Neuinstallation die erwartete Website-Währung mit
der Einstellung «Default Currency» unter «Formulare → Einstellungen»
abgleichen. Gravity Forms verwaltet sie für die gesamte Installation. Der
Formularimport übernimmt Feldpreise und Benachrichtigungsdefinitionen. Bei
fehlender Einstellung auf den Rückfallwert achten. Im geprüften Gravity Forms
3.3.0 ist das USD.
[Gravity Forms Settings](https://docs.gravityforms.com/settings-page/).

Das eingebettete Formular nach einer Änderung der Einstellung im Browser
neu laden. Bei einem Formular mit Preisen die vorgesehenen Eingaben machen,
zwischen Varianten wechseln und prüfen, ob Preis und Total jeweils mit der
erwarteten Währung angezeigt werden. Auch Mengen oder Zusatzoptionen einbeziehen,
wenn sie das Total ändern. Einen neuen Testeintrag über das native Formular
absenden und anhand seiner ID in einem frischen Request mit `GFAPI::get_entry()`
lesen. Gespeicherte Auswahl, `currency` und den Wert des Totalfelds über dessen
Feld-ID gegen das erwartete Ergebnis prüfen. `payment_amount` bezeichnet einen
Zahlungsbetrag. Für das Formular-Total ist der gespeicherte Feldwert massgeblich.
[Totalfeld](https://docs.gravityforms.com/total/) ·
[Eintrag lesen](https://docs.gravityforms.com/searching-and-getting-entries-with-the-gfapi/#get-entry) ·
[Eintragsfelder](https://docs.gravityforms.com/entry-object/).

Die aus diesem Eintrag erzeugte Benachrichtigung in einer isolierten
Testumgebung mit den aufgelösten Merge-Tags prüfen. Wo der Ablauf Preise
enthält, müssen Betrag und Währung mit dem gespeicherten Eintrag
übereinstimmen. Reale Mailzustellung und Zahlungen für den Test sperren.
[Merge-Tags](https://docs.gravityforms.com/merge-tags-reference/).

### Spaltenlayout bei einem Feld pro Zeile

Wenn jedes Feld eine ganze Zeile belegt, prüfe «Fill» als native
Spaltenlayout-Einstellung im Gravity-Forms-Editor. Prüfe jede Formularseite
und die Zeilen mit abhängigen Feldern. Bei «Fixed» und «Slide» können
zusätzliche Layoutmodule geladen werden. Die Wahl bleibt eine gespeicherte
Einstellung des konkreten Formulars. Skyes progressive Auslieferung
akzeptiert «Fill» nur zusammen mit den übrigen Kriterien für einfache
Formulare. Prüfe den tatsächlich gespeicherten Wert im Formular.
[Spaltenlayout in Gravity Forms](https://docs.gravityforms.com/form-settings/).

Vergleiche vor und nach einer Umstellung bei denselben Ansichtsbreiten
Feldreihenfolge, Geometrie, bedingte Felder und berechnete Preise. Prüfe
auch den Tastaturablauf. Erfasse in frischen Browserkontexten die
tatsächlichen Modulabrufe und Fehler. Bei geschlossenen Bereichen beginne
die Aufzeichnung vor dem Öffnen. Wechsle in einem eigenen Durchlauf direkt
nach dem Aufruf zur nächsten Seite, auch in Firefox. Beurteile die
Netzwerkanfragen anhand der installierten Pluginversion und lass
Gravity Forms die Module aus seiner gespeicherten Formularkonfiguration
bestimmen.

Lies bei einer Änderung per GFAPI die gespeicherte Formulardefinition in
einem frischen Request nochmals ein. Das erste Speichern kann die
Reihenfolge der obersten Metaschlüssel ändern. Vergleiche diese Ebene
nach Schlüsseln. Vergleiche ausser der beabsichtigten Layoutänderung alle
verschachtelten Werte und Typen sowie die Reihenfolge der Felder. Erfasse
Feldobjekte für den Vergleich über ihre Klasse und ihre öffentlichen
Eigenschaften.
[Formulare über GFAPI aktualisieren](https://docs.gravityforms.com/updating-forms-with-the-gfapi/).

## Weiterverarbeitung nach der Übermittlung

`gform_after_submission` läuft auch für als Spam gespeicherte Einträge. Eigene
Handler auf die vorgesehenen Formulare begrenzen. Vor einer fachlichen Aktion
eine gültige Eintrags-ID, die passende Formular-ID und den Status `active`
verlangen. Wenn die eigentliche Aktion später in einem Worker läuft, den Eintrag
unmittelbar davor über `GFAPI::get_entry()` erneut prüfen. Ein fehlender,
gelöschter oder inzwischen inaktiver Eintrag löst keine Aktion aus.

Die Folgeaktion an einen beständigen Schlüssel aus Formular, Eintrag und
fachlicher Operation binden. Auch parallele Aufrufe müssen denselben Schlüssel
verwenden. Die Reservierung muss atomar sein oder das Ziel muss eine native
Idempotenzgarantie anbieten. Ein vorher gelesener Erledigt-Marker allein lässt
gleichzeitige Doppelaktionen zu. Bei unklarem Ausgang den tatsächlichen Zustand
der Aktion abgleichen, bevor sie erneut ausgelöst wird. Welche Folgeaktion läuft
und wie ihr Ergebnis geprüft wird, entscheidet der jeweilige Projektadapter.

Im Projekt einen nativen aktiven Eintrag und einen als Spam gespeicherten Eintrag
über getrennte WEBFORM-Fälle erzeugen. Den Handler für denselben aktiven Eintrag
in einem frischen Prozess erneut aufrufen und bei möglichen parallelen Aufrufen
auch diesen Fall prüfen. Kontrollieren, dass die Aktion genau einmal eintritt.
Spam, Papierkorb und fehlende Identitäten müssen ohne Aktion bleiben. Für die
Prüfung ein beobachtbares lokales Ziel mit denselben Wiederholungsregeln verwenden.

## Native Stichprobe mit Gravity Forms 3.3.0

Am 22.12.2026 mit Skye 3.5.0 (`e791ced`), WordPress 7.2, PHP 8.3.37 und
MariaDB 11.4.14 in einer privaten Installation geprüft. Beim Kontrollversuch
im selben PHP-Prozess verwendete die zweite Übermittlung dieselbe Feldinstanz.
Der gültige Wert löste dadurch nochmals den Pflichtfeldfehler aus. In getrennten
Prozessen blieb die ungültige Übermittlung ohne Eintrag. Die gültige lieferte die
Bestätigung und der gespeicherte Wert liess sich nativ zurücklesen.

Eine synthetische Spam-Entscheidung führte zu einem gespeicherten Spam-Eintrag.
Der native Hook erhielt dessen Status. Der Prüfhandler erzeugte einen lokalen
Effekt für den aktiven Eintrag. Wiederholung, Spam, ein inzwischen im Papierkorb
liegender Eintrag und eine fehlende ID lösten keinen weiteren Effekt aus. Die
Stichprobe prüft den PHP-Aufruf und den lokalen Prüfhandler. Für Kundenformulare
bleiben Browserweg, tatsächlich eingesetzte Spamprüfung und Folgeziele separat
abzunehmen.

[GF-Feldmarkup](https://docs.gravityforms.com/gform_field_content/),
[GF-Whole-form-Filter](https://docs.gravityforms.com/gform_get_form_filter/),
[GF-Post-render-Script](https://docs.gravityforms.com/gform_post_render_script/),
[Core-Hookregister](https://developer.wordpress.org/reference/classes/wp_hook/),
[HTML-Klassenadapter](https://developer.wordpress.org/reference/classes/wp_html_tag_processor/add_class/).
WEBFORM und Folgeverarbeitung nach den Herstellerreferenzen vom 22.12.2026.
[GFAPI-Übermittlung](https://docs.gravityforms.com/submitting-forms-with-the-gfapi/),
[gform_after_submission](https://docs.gravityforms.com/gform_after_submission/),
[Eintragsstatus](https://docs.gravityforms.com/entry-object/).
