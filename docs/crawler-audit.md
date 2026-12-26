# Öffentliche SEO- und Crawlerprüfung

`tools/audit-crawlers.py` prüft aktuelle öffentliche URLs über anonyme GETs.
Das Werkzeug ändert weder WordPress noch Indexierung oder Botregeln. Es läuft
ausserhalb des Webroots; Werkzeuge und Berichte gehören nicht ins Theme-Release.
Es benötigt Python ab 3.9 mit Standardbibliothek. Die Website selbst benötigt
dadurch keine Python-Laufzeit.

## Inventar und Projektbedingungen

Ein frisches natives WordPress-Inventar soll alle veröffentlichten öffentlichen
Seiten, Post Types und relevanten Archive enthalten. Eine alte Importdatei oder
die Navigation allein belegt keine Vollständigkeit. Beispiel für ein eigenes
Inventar; die Adressen sind ausdrücklich Platzhalter:

```json
{
  "schema_version": 1,
  "base_url": "https://example.test/",
  "captured_at": "2026-11-08T09:00:00Z",
  "pages": [
    {"url": "https://example.test/", "expected_language": "en"},
    {"url": "https://example.test/de/", "expected_language": "de-CH"},
    {"url": "https://example.test/result/", "expected_indexable": false}
  ],
  "archives": []
}
```

```sh
python3 tools/audit-crawlers.py \
  --base-url https://example.test/ --mode staging \
  --inventory /private/current-inventory.json \
  --expected-language en --minimum-main-characters 200 \
  --required-schema-type Organization \
  --output /private/new-crawler-report.json
```

Sprache, Textumfang und Schematyp im Beispiel sind Projektentscheidungen.
Ohne diese Flags prüft das Werkzeug eine vorhandene HTML-Sprache und nichtleeren
serverseitigen Hauptinhalt; es verlangt keinen bestimmten JSON-LD-Entitätstyp.
`expected_language` im einzelnen Inventareintrag hat Vorrang vor dem globalen
Sprachflag. Schematypen lassen sich mehrfach angeben, etwa `Person` bei einem
passenden persönlichen Auftritt. Das Werkzeug erfindet keine Organisation,
Angebote, Inhalte oder Mindesttextlänge für ein Projekt.

Stage erfordert ein ausdrückliches Inventar und behält `noindex`. Im Modus
`live` ist zusätzlich eine Entdeckung über die native Sitemap möglich. Diese
findet keine Seiten, die bereits in der Sitemap fehlen. Für eine vollständige
Abnahme deshalb auch auf Live ein aktuelles natives Inventar vergleichen.

## Rohtext und redaktioneller Vergleich

Gravity Forms kann die Beschriftung seines [Honeypots](https://docs.gravityforms.com/spam-honeypot-enhancements/)
bei jedem Aufruf ändern. Der Crawler zählt im Rohtext weiterhin alle
Beschriftungen in `main`. Er speichert die Zeichenzahl und den Hash des
Textes mit vereinheitlichten Leerzeichen. Der redaktionelle Vergleich
verwendet zunächst denselben Text.

Prüfe am ausgelieferten Stand im Browser, ob die native Feldhülle und
das Eingabefeld tatsächlich unsichtbar sind. Kontrolliere die geladenen
Styles, die berechnete Anzeige und die Fläche beider Elemente auch ohne
JavaScript. Die regulären Feldbeschriftungen müssen sichtbar bleiben.
Halte URL, Stand und Feld-ID im Projektnachweis fest. Erst dann darf der
Eintrag der geprüften URL beispielsweise so aussehen.

```json
{"url": "https://example.test/contact/", "verified_hidden_honeypots": ["field_7_9"]}
```

Die Liste enthält höchstens 32 IDs und pro Formular genau eine freigegebene
Feldhülle. Der [HTML-Parser](https://docs.python.org/3/library/html.parser.html)
prüft die Zuordnung zum nativen Formular, die Feldklassen, das verbundene
Label, die Beschreibung und das leere Textfeld. Bei geänderter Struktur,
mehrdeutigen IDs, fremdem Weiterleitungsziel oder unvollständiger Antwort
bleibt der ganze Text erhalten und `verified_honeypots_match` schlägt fehl.
Prüfe die Sichtbarkeit nach Änderungen an CSS, Formular oder Anbieter erneut.
Eine reine CSS-Änderung ist am HTML allein nicht erkennbar.

Für `class` und `rel` gelten die [HTML-Trennzeichen](https://html.spec.whatwg.org/multipage/common-microsyntaxes.html#space-separated-tokens).
Ein geschütztes Leerzeichen zwischen zwei Klassen trennt sie nicht. Die
Ausnahme entfällt auch dann, wenn die Feldhülle einen zweiten Feldtyp nennt.
Prüfe bei einer Meldung zur Linkpolicy die tatsächlich ausgelieferten
Zeichen zwischen `noopener` und `noreferrer`.

| Ergebnis im Bericht | Aussage |
| --- | --- |
| `user_agent_main_text_equivalence` | Stimmen die Rohtexte aller Profile je URL überein? |
| `user_agent_editorial_text_equivalence` | Stimmen sie nach den belegten Ausnahmen überein? |
| `observations.excluded_honeypots` | Wie viele Felder entfielen in dieser Antwort? |
| `summary.excluded_honeypots` | Summe über alle Antworten. Ein Feld bei sechs Profilen ergibt sechs Ausnahmen. |

Die Mindestlänge `--minimum-main-characters` gilt für den redaktionellen Text.
Die beiden Textvergleiche bleiben Beobachtungen. Kläre Abweichungen anhand
der jeweiligen Seite. Ein gleiches Ergebnis belegt keine identische Darstellung.

## Indexierung von Listen

Der Prüfer wertet allgemeine und zum jeweiligen Profil passende
[`X-Robots-Tag`- und Meta-Regeln](https://developers.google.com/search/docs/crawling-indexing/robots-meta-tag)
gemeinsam aus. Treffen `index` und `noindex` oder `none` aufeinander, bleibt
die Sperre wirksam und `consistent_index_rules` schlägt fehl. Das gilt auch
für Stage und für Seiten mit `expected_indexable: false`. Der Wert `none`
in `max-image-preview: none` betrifft nur die Bildvorschau.

Bei [mehrfach gesetzten Attributen](https://html.spec.whatwg.org/multipage/parsing.html#parse-error-duplicate-attribute)
zählt wie im Browser das erste. Bei `<meta name="robots" content="index" content="noindex">`
fehlt deshalb die Sperre. Ein [Attribut ohne Wert](https://html.spec.whatwg.org/multipage/syntax.html#attributes-2)
liefert eine leere Zeichenkette. Auch `<meta name="robots" content>` schützt
die Stage allein nicht.

Leite im Projekt die HTTP- und HTML-Ausgabe aus derselben Entscheidung für
die aufgerufene Route ab. Prüfe die Grundliste und die native Folgeseite
getrennt vom Filterergebnis. Vergleiche bei Filterparametern den Header und
den Seitenkopf direkt im Browser. URLs mit Query bleiben ausserhalb des
Crawlerinventars. Erhalte bestehende Zugriffssperren und das Stage-`noindex`.

## Umfang und Grenzen

Ein Lauf prüft höchstens 500 URLs für sechs feste Requestprofile: gewöhnlicher
Browser, Googlebot, bingbot, OAI-SearchBot, Claude-SearchBot und PerplexityBot.
Maximal zwei Worker laufen gleichzeitig. Sitemapentdeckung ist auf 16 Dokumente
und Antworten auf zwei Millionen Bytes begrenzt. Query-, Credential- und
Fragment-URLs werden weder als Inventar akzeptiert noch über Redirects verfolgt.
Off-origin-Redirects bleiben gesperrt. HTTP ist nur für ausdrücklich lokale
Loopback-QA zulässig; sonst ist eine HTTPS-Originwurzel erforderlich.

Geprüft werden unter anderem Status, HTML-Typ, H1, Sprache, Titel,
Beschreibung, Canonical, Open Graph, gültiges JSON-LD, native Robotsregeln,
Snippetfreigabe und die externe Linkpolicy. Direkte Sitemap-`loc`-Einträge werden
von Bild-/Video-Erweiterungen unterschieden. Stage-Sitemap-404 ist eine
Beobachtung. Ein echter Seiten-404 benötigt keinen zusätzlichen `noindex`-Tag.
Fehlende interne Sprungziele sind Fehler. Mögliche verwaiste Seiten, Links
ausserhalb des Inventars und die Anzahl Formulare sind Beobachtungen.
Das Werkzeug sendet keine Formulare ab und folgt keinen weiteren Inhaltslinks.

Die JSON-Ausgabe enthält öffentliche Metadaten, reduzierte Linkziele und
Inhaltshashes, keine vollständigen HTML-Antworten, Cookies oder HTTP-Rohfehler.
URL-Queries und Fragmente werden aus Linknachweisen entfernt. Einen neuen
Report legt es exklusiv mit Modus `0600` an. Vorhandene Dateien und Symlinks
führen vor den Requests zum Abbruch; sie werden nicht überschrieben.

Gleiche Metadaten für die Requestprofile sind ein Prüfkriterium.
Ein bestandener Lauf beweist weder
identisches Gesamtdokument noch Zugang aus echten Bot-IP-Netzen, Aufnahme in
Suchindizes, Rankings oder KI-Zitate. Training-Crawler-Präferenzen werden
getrennt von Such-Crawlern beobachtet. Änderungen an WAF oder Botregeln gehören
nicht zum Werkzeug. Fehlende `llms.txt`-, MCP- oder A2A-Dienste werden nicht als
allgemeiner Fehler eines normalen Websiteprojekts erfunden.

## Herkunft und Prüfung

Quelle ist Rocketsky Website, Commit
`b754c7b26d323f9b24691626e5e6b97a0aea3712`, dort
`tools/audit-crawlers.py` und `tools/test-audit-crawlers.py`. Skye ersetzt die
Rocketsky-spezifische Sprach-, Organisations- und Textumfangserwartung durch die
oben genannten ausdrücklichen Projektbedingungen.

```sh
python3 tools/test-audit-crawlers.py
```

Die Tests verwenden synthetische Antworten und native Parser ohne Netzwerk.
Der [lokale HTTP-Lauf mit Gravity Forms](testing.md#crawler-und-formulartexte)
prüft die Auswertung zusätzlich mit dem HTML des Originalplugins.
Die Primärquellen im Werkzeug behandeln das
[Sitemap-Protokoll](https://www.sitemaps.org/protocol.html),
[Googles technische Suchanforderungen](https://developers.google.com/search/docs/essentials/technical)
und [Robots-Metadaten](https://developers.google.com/search/docs/crawling-indexing/robots-meta-tag)
sowie die getrennten Anbieter-Crawlerverträge. Deren konkrete Fassung muss bei
einer späteren Projektabnahme erneut geprüft werden.
