# Aktuelles verwalten

## GitHub-Phase
Der Claude-interne Bearbeiten-Modus funktioniert auf GitHub nicht. Die Website ist für Pages CMS vorbereitet. Dort erscheinen Beitragsfelder als Formular; neue Beiträge und Fotos werden ins GitHub-Repository gespeichert.

1. `.pages.yml`, `data/aktuelles.json`, `data/aktuelles/`, `index.html` und `favicon.png` ins Website-Repository laden.
2. Unter <https://app.pagescms.org/> mit GitHub anmelden und das Website-Repository verbinden.
3. **Aktuelles** öffnen, Beitrag und optional Foto eintragen und speichern.
4. Pages CMS legt einen GitHub-Commit an. Nach der GitHub-Pages-Veröffentlichung erscheint der Beitrag auf der Website.

Der Link **Beiträge verwalten** im Fussbereich öffnet Pages CMS. Beim ersten Einrichten muss das Repository dort einmalig verbunden werden. Für weitere Redakteure braucht es einen CMS-Zugang bzw. eine Einladung.

Das Kontaktformular sendet ohne Öffnen eines E-Mail-Programms über FormSubmit. Beim ersten Absenden muss die Bernhard Kropf GmbH die Aktivierungsnachricht von FormSubmit bestätigen. Danach werden Anfragen an info@zimda-kropf.ch weitergeleitet.

## Aufbau
Beiträge stehen in `data/aktuelles.json`; Fotos werden unter `data/aktuelles/` gespeichert. Beim späteren Wechsel zu WordPress können die Inhalte separat übernommen werden.


