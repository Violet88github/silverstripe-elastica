<?php

namespace Violet88\Elastica\model;


use Elastica\Index;
use Elastica\Query;
use Elastica\Search;
use SilverStripe\Model\List\ArrayList;
use SilverStripe\Model\List\Map;
use SilverStripe\Model\List\SS_List;
use SilverStripe\Model\ModelData;

/**
 * A list wrapper around the results from a query. Note that not all operations are implemented.
 */
class ResultList extends ModelData implements SS_List {

	private $index;
	private $query;
	private $search = null;
	private $type;

	public function __construct(Index $index, Query $query, $type = NULL) {
		$this->index = $index;
		$this->query = $query;
		$this->type  = $type;
	}

	public function __clone() {
		$this->query = clone $this->query;
		$this->search = null;
	}

	/**
	 * @return \Elastica\Index
	 */
	public function getIndex() {
		return $this->index;
	}

	/**
	 * @return \Elastica\Query
	 */
	public function getQuery() {
		return $this->query;
	}

	/**
	 * @return Elastica search result (cached)
	 */
	public function getSearch() {
		if(!$this->search) {
			// $this->search = $this->index->search($this->query);

			$search = new Search($this->index->getClient());
			$search->addIndex($this->index);
			$search->setOptionsAndQuery(NULL, $this->query);

			/*if($this->type) {
				$search->addType($this->type);
			}*/

			$this->search = $search->search();
		}

		return $this->search;
	}

	/**
	 * @return array
	 */
	public function getResults() {
		return $this->getSearch()->getResults();
	}

	public function getIterator(): \Traversable {
		return new \ArrayIterator($this->toArray());
	}

	public function limit(?int $length, int $offset = 0): SS_List {
		$list = clone $this;

		if ($length !== null) {
			$list->getQuery()->setSize($length);
		}
		$list->getQuery()->setFrom($offset);

		return $list;
	}

	/**
	 * Converts results of type {@link \Elastica\Result}
	 * into their respective {@link DataObject} counterparts.
	 *
	 * @return array DataObject[]
	 */
	public function toArray(): array {
		$result = array();

		/** @var $found \Elastica\Result[] */
		$found = $this->getResults();
		$needed = array();
		$retrieved = array();

		foreach ($found as $item) {

			$type = $item->getSource()['type'];

			if (!array_key_exists($type, $needed)) {
				$needed[$type] = array($item->getSource()['id']);
				$retrieved[$type] = array();
			} else {
				$needed[$type][] = $item->getSource()['id'];
			}
		}

		foreach ($needed as $class => $ids) {
			foreach ($class::get()->byIDs($ids) as $record) {
				$retrieved[$class][$record->ID] = $record;
			}
		}

		foreach ($found as $item) {
			// Safeguards against indexed items which might no longer be in the DB
			if(array_key_exists($item->getSource()['id'], $retrieved[$item->getSource()['type']])) {
                $retrieved[$item->getSource()['type']][$item->getSource()['id']]->Score = $item->getScore();
				$result[] = $retrieved[$item->getSource()['type']][$item->getSource()['id']];
			}
		}

		return $result;
	}

	public function toArrayList(): ArrayList {
		return new ArrayList($this->toArray());
	}

	public function toNestedArray(): array {
		$result = array();

		foreach ($this as $record) {
			$result[] = $record->toMap();
		}

		return $result;
	}

	public function first(): mixed {
		$found = $this->getResults();
		if(isset($found[0]) && $item = $found[0]) {
			$class = $item->getSource()['type'];

			return $class::get()->byID($item->getSource()['id']);
		}

		return null;
	}

	public function last(): mixed {
		return $this->toArrayList()->last();
	}

	public function map(string $key = 'ID', string $title = 'Title'): Map {
		return $this->toArrayList()->map($key, $title);
	}

	public function column(string $col = 'ID'): array {
		if($col == 'ID') {
			$ids = array();

			foreach ($this->getResults() as $result) {
				$ids[] = $result->getId();
			}

			return $ids;
		} else {
			return $this->toArrayList()->column($col);
		}
	}

	public function each(callable $callback): SS_List {
		$this->toArrayList()->each($callback);

		return $this;
	}

	public function count(): int {
		return count($this->toArray());
	}

	public function getTotalHits() {
		return $this->getSearch()->getTotalHits();
	}

	/**
	 * Returns all aggregation results.
	 *
	 * @return array
	 */
	public function getAggregations() {
		return $this->getSearch()->getAggregations();
	}

	/**
	 * Retrieve a specific aggregation from this result set.
	 *
	 * @param string $name the name of the desired aggregation
	 *
	 * @throws Exception\InvalidException if an aggregation by the given name cannot be found
	 *
	 * @return array
	 */
	public function getAggregation($name) {
		return $this->getSearch()->getAggregation($name);
	}

	/**
	 * @ignore
	 */
	public function offsetExists(mixed $offset): bool {
		throw new \Exception();
	}

	/**
	 * @ignore
	 */
	public function offsetGet(mixed $offset): mixed {
		throw new \Exception();
	}

	/**
	 * @ignore
	 */
	public function offsetSet(mixed $offset, mixed $value): void {
		throw new \Exception();
	}

	/**
	 * @ignore
	 */
	public function offsetUnset(mixed $offset): void {
		throw new \Exception();
	}

	/**
	 * @ignore
	 */
	public function add(mixed $item): void {
		throw new \Exception();
	}

	/**
	 * @ignore
	 */
	public function remove(mixed $item) {
		throw new \Exception();
	}

	/**
	 * @ignore
	 */
	public function find(string $key, mixed $value): mixed {
		return $this->toArrayList()->find($key, $value);
	}

	public function columnUnique(string $colName = 'ID'): array {
		return array_values(array_unique($this->column($colName)));
	}

	public function canFilterBy(string $by): bool {
		return $this->toArrayList()->canFilterBy($by);
	}

	public function exists(): bool {
		return $this->count() > 0;
	}

	public function filter(...$args): SS_List {
		return $this->toArrayList()->filter(...$args);
	}

	public function filterAny(...$args): SS_List {
		return $this->toArrayList()->filterAny(...$args);
	}

	public function exclude(...$args): SS_List {
		return $this->toArrayList()->exclude(...$args);
	}

	public function excludeAny(...$args): SS_List {
		return $this->toArrayList()->excludeAny(...$args);
	}

	public function filterByCallback(callable $callback): SS_List {
		return $this->toArrayList()->filterByCallback($callback);
	}

	public function byID(mixed $id): mixed {
		return $this->toArrayList()->byID($id);
	}

	public function byIDs(array $ids): SS_List {
		return $this->toArrayList()->byIDs($ids);
	}

	public function canSortBy(string $by): bool {
		return $this->toArrayList()->canSortBy($by);
	}

	public function sort(...$args): SS_List {
		return $this->toArrayList()->sort(...$args);
	}

	public function reverse(): SS_List {
		return $this->toArrayList()->reverse();
	}

}
