**A dev environment for Semantic Media Wiki**  
  
With container:  
* Adminer: [localhost:8080](http://localhost:8080) for Postgres management  
* Fuseki: [localhost:3030](http://localhost:3030) for SPARQL server  
* Postgres: For postgres database  
* Php-fpm: For Php interpreter
* Nginx: [localhost](http://localhost) For front display

*To install*
Clone repository and launch docker-compose
```
git clone https://github.com/Cyberyann/smw-dev.git
cd smw-dev
docker-compose up --build -d
```
  
Go to Page [http://localhost/install_smw.php](http://localhost/install_smw.php)  
Then do all steps one by one (some of them can be very long)  
  
***When done it's finish.*** 
  
You can go to page [http://localhost](http://localhost)  
and connect with  
User: AdminUser  
Password: mdpAdmin12  
  
  
Database access:
* Server: locahost(for admininer: postgres)
* Database: smw_database
* User: smw_user
* Password: smw_password

*For 403 error in Fuseki display*  
Change to allow stat access to everybody  
- on file fuseki-run/shiro.ini:  
```
/$/server  = anon  
/$/ping    = anon  
/$/metrics = anon  
```  
to  
```
/$/server  = anon
/$/ping    = anon
/$/metrics = anon
/$/stats   = anon
/$/stats/* = anon
```  
- than restart fuseki container  
  
*If problem with data or to rebuild database, launch on PHP-Fpm container*  
`php maintenance/update`  
or  
`php maintenance/run.php /var/www/html/extensions/SemanticMediaWiki/maintenance/rebuildData.php`
