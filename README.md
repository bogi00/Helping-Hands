# Helping Hands

PHP- és MariaDB-alapú közösségi webalkalmazás önkéntes segítség kéréséhez és felajánlásához. A beadási példány tíz képes mintahirdetést tartalmaz.

**[A teljes, futtatható projekt letöltése ZIP-ben](./Helping-Hands.zip?raw=true)**

A tárolóban a fő PHP-fájlok és az adatbázis külön is átnézhetők. Az indításhoz töltsd le és csomagold ki a fenti csomagot.

## Indítás XAMPP alatt

1. A letöltött projektet úgy csomagold ki az XAMPP `htdocs/ok` mappájába, hogy az `index.php` közvetlenül ebbe a mappába kerüljön.
2. Indítsd el az Apache és a MySQL szolgáltatást a XAMPP vezérlőpultján.
3. Egy friss MariaDB-példányon a phpMyAdmin **Importálás** menüpontjában válaszd ki a `sql/team05_ready.sql` fájlt. A szkript létrehozza a `team05` adatbázist. Meglévő `team05` esetén a szkript felülírhatja annak tábláit.
4. Nyisd meg a **http://localhost/ok/** címet. A mintahirdetéseket vendégként is megtekintheted. A hirdetésfeladást és az üzenetküldést saját tesztfiók regisztrálása után próbálhatod ki.

A kapcsolat helyi XAMPP-alapbeállításokat használ. Egyedi beállításhoz a `config.php` fájlban szereplő `HH_DB_*` környezeti változók állíthatók be. A levélküldéshez saját SMTP-beállítás szükséges (a `functions.php` elején szereplő `HH_SMTP_*` változók). A mintaképek forrásai a „Képforrások” oldalon találhatók.

### Adminisztráció kipróbálása helyben

Saját tesztadminhoz készíts egy jelszóhash-t a helyi PHP-val (`password_hash` függvény), majd phpMyAdminban az `admins` táblába szúrj be egy sort a választott `adminName` értékkel és a hash-sel az `adminPass` mezőben. Belépés a `http://localhost/ok/adminLog.php` oldalon.
