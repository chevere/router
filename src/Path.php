<?php

/*
 * This file is part of Chevere.
 *
 * (c) Rodolfo Berrios <rodolfo@chevere.org>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace Chevere\Router;

use Chevere\Regex\Interfaces\RegexInterface;
use Chevere\Regex\Regex;
use Chevere\Router\Interfaces\PathInterface;
use Chevere\Router\Interfaces\VariablesInterface;
use Chevere\Router\Parsers\StrictStd;
use FastRoute\DataGenerator\GroupCountBased as DataGenerator;
use LogicException;
use Throwable;

final class Path implements PathInterface
{
    /**
     * @var array<int, string|array<int, string>>
     */
    private array $data;

    private RegexInterface $regex;

    private VariablesInterface $variables;

    private string $handle;

    public function __construct(
        private string $route
    ) {
        $std = new StrictStd();
        /** @var array<int, string|array{string, string}> $data */
        $data = $std->parse($this->route)[0];
        $this->data = $data;
        $dataGenerator = new DataGenerator();

        try {
            $dataGenerator->addRoute('GET', $this->data, '');
        } catch (Throwable $e) { // @codeCoverageIgnoreStart
            throw new LogicException(
                previous: $e,
                message: sprintf(
                    'Unable to add route `%s`',
                    $this->route
                )
            );
        }
        // @codeCoverageIgnoreEnd
        $this->setHandle();
        $this->variables = new Variables();
        $routerData = array_values(array_filter($dataGenerator->getData()));
        foreach ($this->data as $value) {
            if (! is_array($value)) {
                continue;
            }
            $this->variables = $this->variables
                ->withPut(
                    new Variable(
                        $value[0],
                        new VariableRegex($value[1])
                    )
                );
        }
        $this->regex = new Regex(
            $routerData[0]['GET'][0]['regex'] ?? ('#' . $route . '#') // @phpstan-ignore-line
        );
    }

    public function __toString(): string
    {
        return $this->route;
    }

    public function variables(): VariablesInterface
    {
        return $this->variables;
    }

    public function regex(): RegexInterface
    {
        return $this->regex;
    }

    public function handle(): string
    {
        return $this->handle;
    }

    private function setHandle(): void
    {
        $this->handle = '';
        /**
         * @var string|string[] $el
         */
        foreach ($this->data as $el) {
            $this->handle .= is_string($el)
                ? $el
                : '{' . $el[0] . '}';
        }
    }
}
