<?php

namespace Violet88\Elastica\Extensions;

use Elastica\Document;
use Elastica\Mapping;
use SilverStripe\Core\Extension;
use SilverStripe\ORM\DataObject;
use SilverStripe\Versioned\Versioned;
use Violet88\Elastica\Services\ElasticaService;

/**
 * Adds elastic search integration to a data object.
 */
class Searchable extends Extension {

	public static $mappings = array(
		'Boolean'     => 'boolean',
		'Decimal'     => 'double',
		'Double'      => 'double',
		'Enum'        => 'keyword',
		'Float'       => 'float',
		'HTMLText'    => 'text',
		'HTMLVarchar' => 'text',
		'Int'         => 'integer',
		'SS_Datetime' => 'date',
		'Text'        => 'text',
		'Varchar'     => 'keyword',
		'Year'        => 'integer'
	);

	private $service;

	public function __construct(ElasticaService $service) {
		$this->service = $service;
		parent::__construct();
	}

	/**
	 * @return string
	 */
	public function getElasticaType() {
		return $this->getOwner()->baseClass();
	}

	/**
	 * Gets an array of elastic field definitions.
	 *
	 * @return array
	 */
	public function getElasticaFields() {
        $db = DataObject::getSchema()->databaseFields($this->getOwner());
		$fields = $this->getOwner()->searchableFields();
		$result = array();

		foreach ($fields as $name => $params) {
			$type = null;
			$spec = array();

			if (array_key_exists($name, $db)) {
				$class = $db[$name];

				if (($pos = strpos($class, '('))) {
					$class = substr($class, 0, $pos);
				}

				if (array_key_exists($class, self::$mappings)) {
					$spec['type'] = self::$mappings[$class];
				}
			}

			$result[$name] = $spec;
		}
        $result["type"] = array();
        $result['id'] = array();

		return $result;
	}

	/**
	 * @return Mapping
     */
	public function getElasticaMapping() {
		$mapping = new Mapping();
		$mapping->setProperties($this->getElasticaFields());

		return $mapping;
	}

	public function getElasticaDocument() {
		$fields = array();

		foreach ($this->getOwner()->getElasticaFields() as $field => $config) {
			$fields[$field] = $this->getOwner()->$field;
		}
        $fields['type'] = $this->getOwner()->getClassName();
        $fields['id'] = $this->getOwner()->ID;

		return new Document($this->getOwner()->getClassName().$this->getOwner()->ID, $fields);
	}

	/**
	 * Updates the record in the search index.
	 */
	protected function onAfterWrite() {
		if ($this->isStaged()) {
			return;
		}
		$this->service->index($this->getOwner());
	}

	protected function onAfterPublish() {
		$owner = $this->getOwner();
		$live = Versioned::get_by_stage(get_class($owner), Versioned::LIVE)->byID($owner->ID);
		if ($live) {
			$this->service->index($live);
		}
	}

	protected function onAfterUnpublish() {
		$this->removeFromIndex();
	}

	protected function onAfterArchive() {
		$this->removeFromIndex();
	}

	/**
	 * Removes the record from the search index.
	 */
	protected function onAfterDelete() {
		if ($this->isStaged()) {
			return;
		}
		$this->removeFromIndex();
	}

	protected function isStaged() {
		$owner = $this->getOwner();

		return $owner->hasExtension(Versioned::class) && $owner->hasStages();
	}

	protected function removeFromIndex() {
		try {
			$this->service->remove($this->getOwner());
		} catch (\Elastica\Exception\NotFoundException $e) { }
	}
}
