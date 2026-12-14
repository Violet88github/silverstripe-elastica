<?php

namespace SilverStripe\Elastica\Tasks;

use SilverStripe\Dev\BuildTask;
use SilverStripe\PolyExecution\PolyOutput;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Violet88\Elastica\Services\ElasticaService;

/**
 * Defines and refreshes the elastic search index.
 */
class ReindexTask extends BuildTask
{

	protected string $title = 'Elastic Search Reindex';

	protected static string $description = 'Refreshes the elastic search index';

	/**
	 * @var ElasticaService
	 */
	private $service;

	public function __construct(ElasticaService $service)
	{
		parent::__construct();
		$this->service = $service;
	}

	protected function execute(InputInterface $input, PolyOutput $output): int
	{
		$message = function ($content) use ($output) {
			$output->writeln($content);
		};

		$message('Delete the index');
		$this->service->delete();

		$message('Re-create the index');
		$this->service->create();

		$message('Defining the mappings');
		$this->service->define();

		$message('Refreshing the index: You should see a FINISHED msg soon....');
		$this->service->refresh();
		$message('Refreshing the index FINISHED!!!');

		return Command::SUCCESS;
	}

}
