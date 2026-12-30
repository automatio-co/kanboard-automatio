<?php

namespace Kanboard\Plugin\Automatio;

use Kanboard\Core\Plugin\Base;
use Kanboard\Core\Security\Role;
use Kanboard\Plugin\Automatio\Console\CollectCommand;

/**
 * Give a Kanboard task to the Automatio agent and get the answer as a comment
 *
 * @package Kanboard\Plugin\Automatio
 */
class Plugin extends Base
{
    public function initialize()
    {
        // A run spends the credits of the key's owner, so a project viewer cannot start one.
        $this->projectAccessMap->add('AutomatioController', '*', Role::PROJECT_MEMBER);

        $this->template->hook->attach('template:config:integrations', 'Automatio:config/integration');
        $this->template->hook->attach('template:task:sidebar:after-add-comment', 'Automatio:task/action');
        $this->template->hook->attach('template:task:show:before-comments', 'Automatio:task/running');
        $this->hook->on('template:layout:js', ['template' => 'plugins/Automatio/Assets/automatio.js']);

        if (isset($this->container['cli'])) {
            $this->container['cli']->add(new CollectCommand($this->container));
        }
    }

    public function getClasses()
    {
        return [
            'Plugin\Automatio\Model' => ['AutomatioClient', 'AutomatioModel'],
        ];
    }

    public function getPluginName()
    {
        return 'Automatio';
    }

    public function getPluginDescription()
    {
        return 'Give a task to the Automatio agent: it searches the web, reads pages and writes the answer as a comment. Requires an Automatio account.';
    }

    public function getPluginAuthor()
    {
        return 'Automatio';
    }

    public function getPluginVersion()
    {
        return '1.0.0';
    }

    public function getPluginHomepage()
    {
        return 'https://github.com/automatio-co/kanboard-automatio';
    }

    public function getCompatibleVersion()
    {
        return '>=1.2.40';
    }
}
