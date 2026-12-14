# Pharmacy Stock Portal — No Composer / No LibreOffice for CSV and XLSX

## Requirements
- PHP 8.1+
- MySQL 5.7+ / MariaDB 10.4+
- PHP `pdo_mysql`
- For `.xlsx`: PHP `zip` and `simplexml` extensions
- For `.csv`: native PHP only

No Composer or LibreOffice is used for CSV and XLSX uploads.

## Excel formats
- `.csv`: supported directly by PHP.
- `.xlsx`: read directly using PHP's ZIP and SimpleXML extensions.
- `.xls`: legacy binary Excel format. The project looks for the optional standalone reader at `includes/vendor/SimpleXLS.php`. This reader is not bundled in this ZIP; without it, the importer gives a clear message to save the report as `.xlsx` or CSV. This is the one remaining format requiring an additional reader file.

To enable XLSX in XAMPP, open the active `php.ini`, ensure these extensions are enabled (remove the leading semicolon if present), then restart Apache:
```ini
extension=zip
extension=simplexml
```
Confirm in `phpinfo()` that Zip and SimpleXML are loaded.

## Install
1. Copy the project folder into `E:\xampp\htdocs\projects\pharmacy-stock-portal`.
2. Create a MySQL database and import `database/schema.sql` in phpMyAdmin.
3. Edit `config/config.php` with your database credentials. The default local URL is `http://localhost/projects/pharmacy-stock-portal`.
4. Ensure `storage/uploads/` is writable by PHP.
5. Open `http://localhost/projects/pharmacy-stock-portal/admin` and sign in.
6. Default login: `admin` / `ChangeMe123!`. Change the password immediately.
7. Upload a `.xlsx` or `.csv` stock report.

## Import behaviour
- The importer scans the first 50 rows for the actual medicine header row.
- It reads pharmacy name, address and phone from the rows above the medicine headings.
- It skips blank rows and summary/footer rows.
- It imports all valid medicine records dynamically; no 638-row limit is hardcoded.
- A successful upload replaces the published medicine stock inside a database transaction. A failed parse or database write keeps the previous stock.
- Purchase rate is retained in the database but not shown publicly.

## Pharmacy header example
A report header such as:
`SHRI SAI MEDICOSE | Address : NAI MANDI, BARAUT, UP, , - | Phone : Phone No. 9149121125 | Complete Medicine Report`
is treated as pharmacy metadata, not as a medicine row. The extracted details should be:
- Name: SHRI SAI MEDICOSE
- Address: NAI MANDI, BARAUT, UP
- Phone: 9149121125

## Source fields
`Sr No.`, `Companyname`, `Medicine Name`, `HSSN`, `Type`, `Salt Name`, `Batch No.`, `Expiry Date`, `Pur Rate`, `MRP`, `Rate`, `Qty`, `Total Stock`, `GST %`.

## Security
Use HTTPS on a live site, change the default admin password, set `APP_ENV` to `production`, and protect `storage/` from public access.
