<?php

declare(strict_types=1);

namespace Netgen\Bundle\SiteLegacyBundle\Tests\Core\FieldType\XmlText\Converter;

use DOMDocument;
use Ibexa\Contracts\Core\Repository\PermissionResolver;
use Ibexa\Contracts\Core\Repository\Repository;
use Ibexa\Contracts\Core\Repository\Values\Content\Content as InnerContent;
use Ibexa\Contracts\Core\Repository\Values\Content\ContentInfo as InnerContentInfo;
use Ibexa\Contracts\Core\Repository\Values\Content\Location as InnerLocation;
use Ibexa\Contracts\Core\Repository\Values\Content\VersionInfo;
use Netgen\Bundle\SiteLegacyBundle\Core\FieldType\XmlText\Converter\EmbedToHtml5;
use Netgen\IbexaSiteApi\API\LoadService;
use Netgen\IbexaSiteApi\API\Site;
use Netgen\IbexaSiteApi\API\Values\Content;
use Netgen\IbexaSiteApi\API\Values\ContentInfo;
use Netgen\IbexaSiteApi\API\Values\Location;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpKernel\Controller\ControllerReference;
use Symfony\Component\HttpKernel\Fragment\FragmentHandler;

/**
 * The converter with its real parent class and the types of the installed Site API.
 */
final class EmbedToHtml5Test extends TestCase
{
    public function testContentIsEmbedded(): void
    {
        $content = $this->createContent();
        $loadService = $this->createMock(LoadService::class);
        $loadService->method('loadContent')->with(42)->willReturn($content);

        $reference = $this->convert('<embed object_id="42" view="embed"/>', $loadService);

        self::assertSame($content, $reference->attributes['content']);
        self::assertArrayNotHasKey('location', $reference->attributes);
    }

    public function testLocationIsEmbedded(): void
    {
        $content = $this->createContent();
        $contentInfo = $this->createValue(ContentInfo::class, [
            'innerContentInfo' => $this->createMock(InnerContentInfo::class),
        ]);
        $location = $this->createValue(Location::class, [
            'id' => 43,
            'content' => $content,
            'contentInfo' => $contentInfo,
            'innerLocation' => $this->createMock(InnerLocation::class),
        ]);
        $loadService = $this->createMock(LoadService::class);
        $loadService->method('loadLocation')->with(43)->willReturn($location);

        $reference = $this->convert('<embed node_id="43" view="embed"/>', $loadService);

        self::assertSame($location, $reference->attributes['location']);
        self::assertSame($content, $reference->attributes['content']);
    }

    /**
     * Converts a text with one embed and returns what was rendered for it.
     */
    private function convert(string $embed, LoadService $loadService): ControllerReference
    {
        $permissionResolver = $this->createMock(PermissionResolver::class);
        $permissionResolver->method('canUser')->willReturn(true);
        $repository = $this->createMock(Repository::class);
        $repository->method('getPermissionResolver')->willReturn($permissionResolver);
        $repository->method('sudo')->willReturnCallback(
            static fn (callable $callback) => $callback($repository),
        );
        $site = $this->createMock(Site::class);
        $site->method('getLoadService')->willReturn($loadService);

        $rendered = [];
        $fragmentHandler = $this->createMock(FragmentHandler::class);
        $fragmentHandler->method('render')->willReturnCallback(
            static function ($reference) use (&$rendered): string {
                $rendered[] = $reference;

                return '<p>The embedded item</p>';
            },
        );

        $document = new DOMDocument();
        self::assertTrue($document->loadXML('<section><paragraph>' . $embed . '</paragraph></section>'));
        $converter = new EmbedToHtml5($fragmentHandler, $repository, ['view', 'node_id', 'object_id']);
        $converter->setSite($site);
        $converter->convert($document);

        self::assertSame('<p>The embedded item</p>', $document->getElementsByTagName('embed')->item(0)?->textContent);
        self::assertCount(1, $rendered);
        self::assertInstanceOf(ControllerReference::class, $rendered[0]);
        self::assertSame('ng_content::embedAction', $rendered[0]->controller);

        return $rendered[0];
    }

    private function createContent(): Content
    {
        return $this->createValue(Content::class, [
            'innerContent' => $this->createMock(InnerContent::class),
            'versionInfo' => $this->createValue(VersionInfo::class, ['status' => VersionInfo::STATUS_PUBLISHED]),
        ]);
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $class
     * @param array<string, mixed> $properties
     *
     * @return T
     */
    private function createValue(string $class, array $properties): object
    {
        $value = $this->createMock($class);
        $value->method('__get')->willReturnCallback(static fn (string $name) => $properties[$name]);

        return $value;
    }
}
