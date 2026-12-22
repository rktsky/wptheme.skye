# CI-Schriften in PDF-Ausgaben abnehmen

Wenn ein Projekt CI-Schriften in Downloads verwendet, sind die tatsächlich auf
der Website verwendeten Schnitte die Referenz. Auswahl der Schriften, Layout
und PDF-Erzeugung gehören in das jeweilige Projekt.

## Schriftdateien und Metriken

- Für jede Textrolle im PDF die dazugehörige Webfont-Datei und ihre Prüfsumme
  festhalten. Schriftgewicht, Breite, Kursivschnitt und bei variablen Fonts
  die wirksamen Achsenwerte anhand der ausgelieferten Styles prüfen. Für
  einen PDF-Renderer, der statische Fonts benötigt, aus diesen Werten die
  konkrete Instanz ableiten. Glyphen und Metriken für den Satz aus demselben
  Schnitt verwenden. [Statische Instanzen mit fontTools](https://fonttools.readthedocs.io/en/latest/varLib/instancer.html)
- Lizenz für PDF-Einbettung, Subsetting und gegebenenfalls Konvertierung
  oder Namensänderung prüfen. Die technischen Einbettungsflags der Schrift
  zusätzlich berücksichtigen. Originaldateien und Lizenzinformationen
  erhalten. Prüftools lokal oder in der CI getrennt von der Serverlaufzeit
  betreiben. [OpenType-Einbettungsflags](https://learn.microsoft.com/en-us/typography/opentype/spec/os2#fstype)
- Verschiedene Schnitte können intern denselben PostScript-Namen tragen.
  Bindet der Renderer seine Fonts anhand des Namens, die Schnitte mit
  eindeutigen Kennungen registrieren. Erfordert dies eine Namensanpassung,
  nur eine dafür lizenzierte, erzeugte Kopie verwenden. Glyphenformen,
  Zeichenbelegung und Laufweiten in der abgeleiteten Instanz prüfen.
  [OpenType-Namensfelder](https://learn.microsoft.com/en-us/typography/opentype/spec/name)

## Ausgelieferte Datei prüfen

1. Das PDF über den tatsächlichen Download-Einstieg des geprüften Stands
   abrufen. Eine Probe wählen, die jeden erwarteten Schnitt sichtbar verwendet.
   PDF-Datei, geprüften Stand und verwendete Fontquellen anhand ihrer
   Prüfsummen festhalten.
2. Die Schriften inventarisieren, etwa mit `pdffonts`. Die beim Schreiben der
   erwarteten Textrollen verwendeten Ressourcen anhand ihrer `Tf`-Auswahl im
   Inhaltsstrom prüfen. Aufgelöste Fontressourcen führen über ihre Deskriptoren
   zu den eingebetteten Programmen (`FontFile`, `FontFile2` oder `FontFile3`).
   Bei zusammengesetzten Schriften den Deskriptor über `DescendantFonts`
   auflösen.
   [PDF-Referenz, Abschnitt 5.8](https://opensource.adobe.com/dc-acrobat-sdk-docs/pdfstandards/pdfreference1.7old.pdf#page=465)
3. Die Font-Streams dekodieren, etwa mit `mutool show -b` und der zuvor
   ermittelten Stream-Objektnummer, oder mit der Stream-API eines PDF-Parsers.
   Bei unveränderter vollständiger Einbettung den Hash der dekodierten Bytes
   mit dem vorbereiteten Einbettungsfont vergleichen. Bei Subsets oder
   umgeschriebenen Fonttabellen die Zuordnung der verwendeten Glyphen, ihre
   Formen und Laufweiten mit dem erwarteten Schnitt vergleichen. Ein anderer
   Stream-Hash allein belegt dabei noch keine korrekte Zuordnung.
   [MuPDF-Stream-Ausgabe](https://mupdf.readthedocs.io/en/latest/tools/mutool-show.html)
4. Alle Seiten derselben Datei in ein neues Prüfverzeichnis rendern.
   Schriftwechsel, Sonderzeichen, Umbrüche, Seitenzahlen und Abschlüsse
   visuell prüfen. Repräsentativen Text extrahieren und vorhandene Links auf
   ihre Ziele kontrollieren. Die Vorschau anhand der aktuellen PDF-Seitenzahl
   prüfen, damit alte Vorschaubilder keine fehlenden Seiten verdecken.

Wenn ein Projekt mehrere PDFs mit demselben Renderer erzeugt, die Zuordnung
der erwarteten Textrollen zu den eingebetteten Fonts im Projekttest
festhalten. Eine Gegenprobe mit einem vertauschten Schnitt oder einer
Ersatzschrift zeigt, ob die Prüfung einen falschen Font tatsächlich erkennt.
