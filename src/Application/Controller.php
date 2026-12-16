<?php

declare(strict_types=1);

namespace EntryKissj\Application;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\ClientException;
use GuzzleHttp\Exception\GuzzleException;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use RuntimeException;
use Slim\Interfaces\RouteParserInterface;
use Slim\Routing\RouteContext;
use Slim\Views\Twig;
use Twig\Error\LoaderError;
use Twig\Error\RuntimeError;
use Twig\Error\SyntaxError;

class Controller
{
    // explicit paidOnly - kissj falls back to paid-only anyway, but logs a warning when the param is missing
    public const URL_KISSJ = 'v3/entry/list?paidOnly=1';
    public const BEARER_TOKEN_SESSION = 'bearerToken';
    private const BEARER_TOKEN_FORM = 'bearerToken';

    public static function getSessionBearerToken(): string
    {
        $token = $_SESSION[self::BEARER_TOKEN_SESSION] ?? '';

        return is_string($token) ? $token : '';
    }

    public function showBearerTokenInput(
        Response $response,
        Twig $twig,
    ): Response {
        return $twig->render(
            $response,
            'setBearerToken.twig',
        );
    }

    public function setBearerToken(
        Request $request,
        Response $response,
    ): Response {
        /** @var array<mixed> $parsedBody */
        $parsedBody = $request->getParsedBody();
        if (array_key_exists('bearerToken', $parsedBody) === false) {
            throw new RuntimeException('Bearer token is missing');
        }
        $_SESSION[self::BEARER_TOKEN_SESSION] = $parsedBody[self::BEARER_TOKEN_FORM];

        return $this->getRedirectResponse($request, $response, 'list');
    }

    /**
     * @throws SyntaxError
     * @throws GuzzleException
     * @throws RuntimeError
     * @throws LoaderError
     */
    public function list(
        Request $request,
        Response $response,
        Client $httpClient,
        Twig $twig,
    ): Response {
        try {
            $httpResponse = $httpClient->get(self::URL_KISSJ);
        } catch (ClientException $e) {
            if ($e->getResponse()->getStatusCode() === 401) {
                return $this->getRedirectResponse($request, $response, 'showBearerTokenInput');
            }

            throw $e;
        }
        $body = (string)$httpResponse->getBody();
        $jsonDecode = json_decode($body, true, 512, JSON_THROW_ON_ERROR);
        if (is_array($jsonDecode) && is_array($jsonDecode['roles'] ?? null)) {
            $jsonDecode['roles'] = array_map($this->markMissingSfh(...), $jsonDecode['roles']);
        }

        // not HttpOnly - sendEntryRequest.js must read the token to call kissj directly
        $bearerTokenCookie = sprintf(
            'bearerToken=%s; Max-Age=86400; Path=/; SameSite=Strict%s',
            urlencode(self::getSessionBearerToken()),
            isset($_SERVER['HTTPS']) ? '; Secure' : '',
        );
        $response = $response->withHeader('Set-Cookie', $bearerTokenCookie);
        return $twig->render(
            $response,
            'main.twig',
            ['list' => $jsonDecode],
        );
    }

    private function markMissingSfh(mixed $people): mixed
    {
        if (is_array($people) === false) {
            return $people;
        }

        return array_map($this->markPersonMissingSfh(...), $people);
    }

    private function markPersonMissingSfh(mixed $person): mixed
    {
        if (is_array($person) === false) {
            return $person;
        }
        $members = $this->markMissingSfh($person['participants'] ?? []);
        $sfhMissing = ($person['sfhRequired'] ?? false) === true && ($person['sfh'] ?? false) !== true;
        $person['participants'] = $members;
        $person['sfhMissing'] = $sfhMissing;
        $person['groupSfhMissingNames'] = array_merge(
            $sfhMissing === true ? [$this->getFullName($person)] : [],
            $this->getMembersMissingSfhNames($members),
        );

        return $person;
    }

    /**
     * @return array<mixed>
     */
    private function getMembersMissingSfhNames(mixed $members): array
    {
        if (is_array($members) === false) {
            return [];
        }

        return array_merge(
            [],
            ...array_map(
                fn (mixed $member): array => is_array($member) ? (array)$member['groupSfhMissingNames'] : [],
                array_values($members),
            ),
        );
    }

    /**
     * @param array<mixed> $person
     */
    private function getFullName(array $person): string
    {
        $names = array_filter([$person['firstname'] ?? null, $person['lastname'] ?? null], is_string(...));

        return trim(implode(' ', $names));
    }

    /**
     * @param array<string,string> $arguments
     */
    private function getRedirectResponse(
        Request $request,
        Response $response,
        string $routeName,
        array $arguments = [],
    ): Response {
        return $response
            ->withHeader('Location', $this->getRouter($request)->urlFor($routeName, $arguments))
            ->withStatus(302);
    }

    protected function getRouter(Request $request): RouteParserInterface
    {
        return RouteContext::fromRequest($request)->getRouteParser();
    }
}
