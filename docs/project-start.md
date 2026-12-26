# Ein eigenständiges Theme starten

Der [Projektstarter](../tools/start-project.php) legt ein neues Repository mit der Historie eines Skye-Releases an. Er ist für das erste Aufsetzen gedacht. Für eine [spätere Übernahme](#skye-später-aktualisieren) bleibt der bestehende Fork die Arbeitsgrundlage.

## Ausgangspunkt prüfen

Wähle den vereinbarten stabilen [Skye-Release](https://github.com/rktsky/wptheme.skye/releases). Verwende eine vollständige lokale Git-Kopie des Originals mit dem Projektstarter, PHP ab 8.3 und Composer. Prüfe den Tag im Original und in der lokalen Kopie. Das Beispiel verwendet `v3.6.3`.

```sh
tag=v3.6.3
git remote -v
git status --short --branch
git rev-parse HEAD
git ls-remote --tags https://github.com/rktsky/wptheme.skye.git "refs/tags/$tag" "refs/tags/$tag^{}"
git rev-parse --verify "refs/tags/$tag^{commit}"
```

Vergleiche bei annotierten Tags den Eintrag mit `^{}` mit dem lokal aufgelösten Commit. Bei einem einfachen Tag ist es die einzige ID. Fehlt der Tag, hole ihn gezielt aus dem Original. Bei Abweichungen die Herkunft klären und den lokalen Tag erhalten. Die Versionsangabe auf `master` kann unverändert bleiben, während weitere Änderungen hinzukommen.

## Projekt anlegen

Führe die Befehle in der Wurzel der Skye-Quellen aus. Wähle ein freies Ziel neben dem Quellverzeichnis. Nutze den öffentlichen Host ohne Protokoll und Pfad. Der Name nach `wptheme.` besteht aus Kleinbuchstaben, Zahlen und einzelnen Bindestrichen. Gib die Projektversion unabhängig von der Skye-Version an.

```sh
ziel="$(dirname "$PWD")/wptheme.river"
composer install --working-dir=tools/coding-standards --no-scripts --no-interaction
php tools/start-project.php "$tag" "$ziel" river.example.test 0.1.0
php tools/coding-standards/check.php "$ziel"
git -C "$ziel" status --short --branch
git -C "$ziel" remote -v
git -C "$ziel" diff
```

Der Starter nutzt lokales Git und den bereits für die Architekturprüfung vorgesehenen PHP-Parser. Er arbeitet ohne Netzwerkzugriff auf GitHub. Die Prüfung der Veröffentlichung und der Herkunft erfolgt deshalb vorher. Er erstellt weder ein Remote noch einen eigenen Commit. Bestehende Pfade, flache Klone und Quellen ohne den erforderlichen Ausschluss für `docs/` werden abgewiesen. Bricht eine Prüfung nach dem Auschecken ab, bleibt der neue Ordner zur Kontrolle erhalten. Verwende ihn erst nach Prüfung des Fehlers.

Der neue Branch `master` beginnt beim aufgelösten Release-Commit. Die Historie bleibt für spätere Vergleiche erhalten. Ein installierbares Paket oder `git archive` lässt unter anderem Entwicklungsquellen aus. Das Werkzeug selbst und seine [öffentliche README](../README.tpl.md) und [Projektvorlage](project.tpl.md) können neuer sein. Der Fork behält die Laufzeit, Werkzeuge und Tests aus dem Tag. Ein Projekt aus `v3.5.2` übernimmt damit noch keine späteren Laufzeitkorrekturen oder Release-Prüfungen.

## Vor dem ersten Projektcommit

- Prüfe den WordPress-Namen, die öffentliche Theme-URI, Beschreibung, Version und die Textdomain. Im Beispiel sind Verzeichnis und npm-Paket `wptheme.river`, die Textdomain lautet `wptheme-river`. Das Theme lädt seine Übersetzungen aus `/lang`. Der Starter liefert keine neuen Übersetzungskataloge.
- Der PHP-Parser ersetzt nur die erkannten wörtlichen Domainargumente. Vergleiche die Änderung mit der Registrierung und der gerenderten Ausgabe. Hooks, Namespaces, Handles, Optionsnamen und ACF-Schlüssel bleiben erhalten. Im Lockfile ändern sich nur Name und Version.
- Lies auch die neu angelegte Datei `docs/project.md`. Sie steht als neue Datei noch nicht im normalen Diff. Ergänze den Werkzeugstand, die Projektentscheide und die tatsächlich ausgeführten Prüfungen. Füge sie dem Projektcommit ausdrücklich hinzu. Der Export schliesst `docs/` aus. Die Sichtbarkeit des Repositorys gilt unabhängig davon. Halte Zugangsdaten und private Betriebsdaten aus Git heraus.
- Prüfe `README.md` und `CHANGELOG.md` als öffentliche Dateien. Ersetze die Vorschau vor der Übergabe durch ein echtes Projektbild mit 1200 × 900 Pixeln. Verwende je nach tatsächlicher Kodierung `screenshot.jpg` oder `screenshot.png` und kontrolliere die Anzeige in WordPress.

Wechsle ins Projekt. Nutze für Build und Watch die dort festgelegten Laufzeiten. Prüfe, dass eine Änderung an einer Quelle tatsächlich eine neue Ausgabe im Manifest erzeugt. Stelle die Teständerung wieder her und beende den Watch-Prozess.

```sh
cd "$ziel"
npm ci --ignore-scripts
npm run build
npm run watch
```

Führe die [Projektprüfungen](testing-setup.md) aus. Kontrolliere vor dem Commit mit `git diff --cached` auch die neu hinzugefügten Dateien. Erstelle den [Export](release.md) aus dem sauberen Projektcommit. Aktiviere ihn in einer isolierten Installation unter dem echten Verzeichnisnamen. Vergleiche den installierten Stand mit `release.json`. Prüfe die Übersetzungsdomain an einer tatsächlich gerenderten Zeichenkette, die URLs der kompilierten Dateien und den Updateweg im Backend.

## Skye später aktualisieren

Ermittle die zuletzt übernommene Revision aus der Projektdokumentation und der Git-Historie. Vergleiche sie mit dem nächsten geprüften Ziel und übernimm die passenden Änderungen auf einem eigenen Branch. Erhalte die Projektidentität einschliesslich Version, Menüzuordnungen und gespeicherten Werten. Prüfe eingehende Übersetzungsaufrufe und Konflikte im Lockfile. Halte die neue Basis und bewusst ausgelassene Änderungen im Projekt fest.

Prüfe die tatsächlichen Verbraucher der Änderungen. Dazu gehören je nach Umfang Inhaltsquellen, ACF-Feldreferenzen, SEO, Formulare, Medien und Auslieferung. Halte lokale Nachweise, Stage-Abnahme und den installierten Live-Stand getrennt fest.

## WordPress-Referenzen

- [Theme-Header](https://developer.wordpress.org/themes/core-concepts/main-stylesheet/) und [Auslesen durch Core](https://developer.wordpress.org/reference/functions/get_file_data/)
- [Übersetzbare Theme-Texte](https://developer.wordpress.org/themes/advanced-topics/internationalization/) und [Registrierung der Textdomain](https://developer.wordpress.org/reference/functions/load_theme_textdomain/)
