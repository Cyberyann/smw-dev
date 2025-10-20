docker-compose up --build -d

https://www.mediawiki.org/wiki/Extension:WikiEditor
https://www.mediawiki.org/wiki/VisualEditor
Dans installation par defaut

https://www.mediawiki.org/wiki/Extension:Page_Forms
Création répertoire extensions/PageForms
récupération zip https://github.com/wikimedia/mediawiki-extensions-PageForms/archive/6.0.1.zip
copier contenu dans extensions/PageForms
ajouter wfLoadExtension( 'PageForms' ); dans LocalSettings.php

https://www.mediawiki.org/wiki/Extension:SPARQL
COMPOSER=composer.local.json composer require --no-update professional-wiki/sparql:~1.0
ajouter dans LocalSttings
- wfLoadExtension( 'SPARQL' );
Lancer composer install 

https://www.mediawiki.org/wiki/Extension:Semantic_MediaWiki
COMPOSER=composer.local.json php composer.phar require --no-update mediawiki/semantic-media-wiki
composer update --no-dev
ajouter dans LocalSttings
- wfLoadExtension( 'SemanticMediaWiki' );
- enableSemantics( 'example.org' ); 
- $smwgDefaultStore = 'SMW\SPARQLStore\SPARQLStore';
- $smwgSparqlRepositoryConnector = 'fuseki';
- $smwgSparqlEndpoint["query"] = 'http://localhost:3030/wiki_tdb/query';
- $smwgSparqlEndpoint["update"] = 'http://localhost:3030/wiki_tdb/update';
- $smwgSparqlEndpoint["data"] = '';
- $smwgSparqlDefaultGraph = 'http://localhost:8080/';

lancer php maintenance/update.php
ou 
lancer php extensions/SemanticMediaWiki/maintenance/setupStore.php

https://www.mediawiki.org/wiki/Extension:Semantic_Result_Formats
Ajouter "mediawiki/semantic-result-formats": "~5.0" dans le composer.local.json
composer update --no-dev
ajouter dans LocalSttings
- wfLoadExtension( 'SemanticResultFormats' );

si changement dans LocalSettings
se connecter au docker
docker exec -it mediawiki-lemp-stack-1 bash
lancer les deux requetes
php maintenance/run.php /var/www/html/extensions/SemanticMediaWiki/maintenance/setupStore.php
php maintenance/run.php /var/www/html/extensions/SemanticMediaWiki/maintenance/rebuildData.php

fuseki shiro.ini: change 
/$/server  = anon
/$/ping    = anon
/$/metrics = anon
to
/$/server  = anon
/$/ping    = anon
/$/metrics = anon
/$/stats   = anon
/$/stats/* = anon



liens Confluence
https://confluence.akka.eu/spaces/AKRSCIMIN/pages/2475229448/SCIMIN-Knowledge+Base+-+SMW



diff --git a/includes/libs/rdbms/database/DatabaseMySQL.php b/includes/libs/rdbms/database/DatabaseMySQL.php
index 3a4cbf3..288d064 100644
--- a/includes/libs/rdbms/database/DatabaseMySQL.php
+++ b/includes/libs/rdbms/database/DatabaseMySQL.php
@@ -391,7 +391,7 @@
 		$res = $this->query( $query, __METHOD__ );
 		$row = $res->fetchObject();
 
-		return $row && (bool)$row->Value;
+		return $row && $row->Value && $row->Value !== 'OFF';
 	}
 
 	/**