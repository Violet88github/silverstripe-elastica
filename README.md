# Silverstripe Elastica Module

Indexes Silverstripe DataObjects in Elasticsearch and lets you search them, using [ruflin/elastica](https://github.com/ruflin/Elastica).

## Compatibility

| Module version | Silverstripe CMS | PHP | Elasticsearch | Branch |
|---|---|---|---|---|
| `^6.0` | 6.x | 8.3+ | 7.x | `6` |
| `^5.0` | 5.4+ | 8.1+ | 7.x | `5` |
| `4.x-dev` | 4.x | 7.4+ | 7.x | `4` |

## Installation

```bash
composer require violet88/silverstripe-elastica:^6.0
```

Use `^5.0` for a CMS 5 project.

## Configuration

Add the following to a file called `dependencies.yml`:

```yaml
SilverStripe\Core\Injector\Injector:
  Elastica\Client:
    constructor:
      - host: '`ELASTICA_HOST`'
        port: '`ELASTICA_PORT`'
        transport: '<TRANSPORT TYPE>'
        username: '<USERNAME>'
        password: '<PASSWORD>'
        auth_type: '<AUTH TYPE>'
  SilverStripe\Elastica\Tasks\ReindexTask:
    constructor:
      - '%$Violet88\Elastica\Services\ElasticaService'
  Violet88\Elastica\Extensions\Searchable:
    constructor:
      - '%$Violet88\Elastica\Services\ElasticaService'
  Violet88\Elastica\Services\ElasticaService:
    constructor:
      - '%$Elastica\Client'
      - '<INDEX NAME>'
```

Add the `Searchable` extension to every class that should be indexed:

```yaml
Page:
  extensions:
    - Violet88\Elastica\Extensions\Searchable
```

Or register them from environment variables in `_config.php`:

```php
use SilverStripe\Core\Config\Config;
use SilverStripe\Core\Environment;
use SilverStripe\Core\Injector\Injector;

if (!empty(Environment::getEnv('ELASTICASERVICE_INDEX'))) {
    Config::modify()->set(Injector::class, 'Violet88\Elastica\Services\ElasticaService', [
        'constructor' => [
            '%$Elastica\Client',
            Environment::getEnv('ELASTICASERVICE_INDEX'),
        ],
    ]);

    if (!empty(Environment::getEnv('ELASTICASERVICE_SEARCHABLE'))) {
        foreach (unserialize(Environment::getEnv('ELASTICASERVICE_SEARCHABLE')) as $class) {
            $class::add_extension('Violet88\Elastica\Extensions\Searchable');
        }
    }
}
```

Environment variables:

```dotenv
ELASTICASERVICE_INDEX='<NAME OF INDEX>'
ELASTICASERVICE_SEARCHABLE='<SERIALIZED ARRAY OF SEARCHABLE CLASSES>'
ELASTICA_HOST='<ELASTICSEARCH HOST>'
ELASTICA_PORT='<ELASTICSEARCH PORT>'
```

## How indexing works

* **Versioned records** (pages, and any DataObject with `Versioned`) are indexed when they are published, using the live version. Saving a draft does not change the index. Unpublishing or archiving removes the record from the index.
* **Other records** are indexed on every write and removed on delete.
* Records with `ShowInSearch` set to false are removed from the index.
* Override `getElasticaFields()`, `getElasticaMapping()` or `getElasticaDocument()` on your class to control what is indexed.

## Reindexing

Rebuild the whole index from the live data:

```bash
vendor/bin/sake tasks:SilverStripe-Elastica-Tasks-ReindexTask
```

On CMS 5 use `vendor/bin/sake dev/tasks/SilverStripe-Elastica-Tasks-ReindexTask`.

## Searching

```php
$service = Injector::inst()->get('Violet88\Elastica\Services\ElasticaService');
$results = $service->search(['query' => ['match' => ['Content' => 'search term']]]);

foreach ($results->limit(10) as $record) {
    echo $record->Title . ' ' . $record->Score;
}
```

`search()` returns a `ResultList`, an `SS_List` of the matching DataObjects that you can loop over in templates. `getTotalHits()` and `getAggregations()` give access to the raw Elasticsearch result.

## Upgrading from 4.x

* Requires Silverstripe CMS 5.4+ (`^5.0`) or CMS 6 (`^6.0`).
* Versioned records are no longer indexed on draft saves, only on publish. Run the reindex task once after upgrading.
* On CMS 6 the reindex task runs through the new `sake` command shown above.
