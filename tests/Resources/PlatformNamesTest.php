<?php

declare(strict_types=1);

namespace Netgen\Bundle\SiteLegacyBundle\Tests\Resources;

use Ibexa\Bundle\Core\IbexaCoreBundle;
use Ibexa\Bundle\Core\Imagine\VariationPathGenerator;
use Ibexa\Bundle\Core\Imagine\VariationPurger\ImageFileVariationPurger;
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
    public function testImageVariationsUseThePathsOfLegacy(): void
    {
        $container = $this->loadConfiguration(
            dirname((string) (new ReflectionClass(IbexaCoreBundle::class))->getFileName()) . '/Resources/config',
            'image.yml',
        );
        (new ImageVariationPass())->process($container);

        $generatorClass = $container->findDefinition('ibexa.image_alias.variation_path_generator')->getClass();
        self::assertIsString($generatorClass);
        $generator = new $generatorClass();
        self::assertInstanceOf(VariationPathGenerator::class, $generator);
        self::assertSame('images/1-1-eng-GB/photo_large.jpg', $generator->getVariationPath('images/1-1-eng-GB/photo.jpg', 'large'));

        self::assertTrue($container->hasDefinition((string) $container->getAlias('ibexa.image_alias.variation_purger')));
        self::assertSame(ImageFileVariationPurger::class, (string) $container->getAlias('ibexa.image_alias.variation_purger'));
    }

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
