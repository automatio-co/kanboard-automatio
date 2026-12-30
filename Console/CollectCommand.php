<?php

namespace Kanboard\Plugin\Automatio\Console;

use Kanboard\Console\BaseCommand;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Write the answers of finished runs, also when nobody has the task open
 *
 * @package Kanboard\Plugin\Automatio\Console
 */
class CollectCommand extends BaseCommand
{
    protected function configure()
    {
        $this
            ->setName('automatio:collect')
            ->setDescription('Add the answers of finished Automatio runs as comments');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $output->writeln($this->automatioModel->collectAll().' answers added');
        return 0;
    }
}
