<?php

declare(strict_types=1);

namespace Netgen\Bundle\SiteLegacyBundle\Tests\Resources;

use Ibexa\Contracts\Core\Repository\Values\User\User;
use Ibexa\Core\MVC\Symfony\Templating\Twig\Extension\FieldRenderingExtension;
use Netgen\Bundle\SiteLegacyBundle\DependencyInjection\Compiler\ImageVariationPass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\YamlFileLoader;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;

use function dirname;

/**
 * The bundle uses names of the installed platform: a name nobody reads stops nothing, it just has no effect.
 */
final class PlatformNamesTest extends TestCase
{
    public function testUserConverterIsRegisteredForTheClassOfUsers(): void
    {
        $container = $this->loadConfiguration($this->getBundleDirectory() . '/Resources/config', 'templating.yml');

        $tags = $container->getDefinition('netgen_site_legacy.templating.converter.user')
            ->getTag('ezpublish_legacy.templating.converter');

        // The converter is found by the exact class name of an object
        self::assertCount(1, $tags);
        self::assertTrue(is_subclass_of($tags[0]['for'], User::class));
        self::assertSame($tags[0]['for'], (new ReflectionClass($tags[0]['for']))->getName());
    }

    #[DataProvider('provideTemplates')]
    public function testTemplateUsesFunctionsOfThePlatform(string $template): void
    {
        $twig = new Environment(new FilesystemLoader($this->getBundleDirectory() . '/Resources/views'));
        $extension = (new ReflectionClass(FieldRenderingExtension::class))->newInstanceWithoutConstructor();
        foreach ($extension->getFunctions() as $function) {
            $twig->addFunction($function);
        }

        self::assertSame($template, $twig->load($template)->getTemplateName());
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function provideTemplates(): iterable
    {
        yield 'view' => ['field_type/novaseometas/field/view.html.twig'];
        yield 'edit' => ['field_type/novaseometas/field/edit.html.twig'];
    }

    private function loadConfiguration(string $directory, string $file): ContainerBuilder
    {
        $container = new ContainerBuilder();
        (new YamlFileLoader($container, new FileLocator($directory)))->load($file);

        return $container;
    }

    /**
     * The installed bundle, not the directory of this test.
     */
    private function getBundleDirectory(): string
    {
        return dirname((string) (new ReflectionClass(ImageVariationPass::class))->getFileName(), 3);
    }
}
