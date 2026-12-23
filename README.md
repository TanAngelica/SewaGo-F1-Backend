# SewaGo-Feature-2-Backend
By Nurain Nabiihah

Requirements
XAMPP with PHP 8.1+ and MySQL
Visual Studio Code
phpMyAdmin
Setup
Copy the project folder into XAMPP's htdocs/sewago directory.
Start Apache and MySQL in the XAMPP Control Panel.
Open phpMyAdmin through http://localhost/phpmyadmin.
Import schema.sql to create the SewaGo database and its tables.
Ensure that the vehicles table contains the initial 18 vehicle records.
Check the database connection settings in index.php. The default local development username is root with an empty password.
Ensure that index.php, style.css and the vehicle image files are available in the project directory.
Open in the web browser.
Back-End Structure
index.php – Database connection, search input processing, price validation, SQL filtering, dynamic vehicle display and booking integration.
schema.sql – Database structure, table relationships and initial vehicle records.
style.css – Vehicle catalogue, search form and responsive interface styling.
Vehicle image files – Images displayed on the vehicle catalogue.
Flow
Home Page → Search Criteria → HTTP GET Request → PHP Input Validation → SQL Query → MySQL Database → Filtered Vehicle Results → Book Now → Vehicle Booking Form
Main Functions
Retrieve vehicle information from MySQL.
Search vehicles by full or partial model name.
Filter vehicles by type.
Filter vehicles by minimum and maximum rental prices.
Apply multiple search criteria.
Display matching vehicle records and result count.
Validate incorrect rental price inputs.
Pass the selected vehicle ID to Feature 2.
Security
PDO prepared statements, server-side input validation, HTML output escaping, database constraints, environment variable support and database exception handling.
