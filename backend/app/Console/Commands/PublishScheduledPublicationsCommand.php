<?php
namespace App\Console\Commands;
use App\Actions\Publications\PublishScheduledPublicationsAction;
use Illuminate\Console\Command;
class PublishScheduledPublicationsCommand extends Command
{
    protected $signature = 'publications:publish-scheduled';
    protected $description = 'Publish due scheduled publications';
    public function handle(PublishScheduledPublicationsAction $publish): int
    {
        $this->info('Published: '.$publish()); return self::SUCCESS;
    }
}
