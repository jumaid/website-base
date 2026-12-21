<?php

namespace App\Console\Commands;

use App\Services\ContentPublishingService;
use App\Services\WebsiteBuilderService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('cms:publish-scheduled')]
#[Description('Publish scheduled CMS pages, articles and website-builder layouts whose publish time has passed')]
class PublishScheduledContent extends Command
{
    public function handle(ContentPublishingService $publishingService, WebsiteBuilderService $builderService): int
    {
        $published = $publishingService->publishDueContent();
        $layouts = $builderService->publishDueLayouts();

        $this->info("Published {$published} scheduled item(s) and {$layouts} scheduled layout(s).");

        return self::SUCCESS;
    }
}
