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
    // explicit paidOnly - kissj falls back to paid-only anyway, but logs an alert when the param is missing
    public const URL_KISSJ = 'v3/entry/list?paidOnly=true';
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
        SignList $signList,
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

        if (is_array($jsonDecode)) {
            $roles = $jsonDecode['roles'] ?? null;
            if (is_array($roles)) {
                foreach ($roles as $roleKey => $rolePart) {
                    if (is_array($rolePart)) {
                        $roles[$roleKey] = $this->markPeopleToSign($rolePart, $signList);
                    }
                }
                $jsonDecode['roles'] = $roles;
            }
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
            [
                'list' => $jsonDecode,
                'signUnmatched' => $signList->getUnmatchedNames(),
                'signNames' => $signList->getNormalizedNames(),
            ],
        );
    }

    /**
     * @param array<mixed> $participants
     * @return array<mixed>
     */
    private function markPeopleToSign(array $participants, SignList $signList): array
    {
        foreach ($participants as $id => $participant) {
            if (is_array($participant) === false) {
                continue;
            }
            $firstname = $participant['firstname'] ?? '';
            $lastname = $participant['lastname'] ?? '';
            $participant['needsSign'] = $signList->isListed(
                is_string($firstname) ? $firstname : '',
                is_string($lastname) ? $lastname : '',
            );
            if (isset($participant['participants']) && is_array($participant['participants'])) {
                $participant['participants'] = $this->markPeopleToSign($participant['participants'], $signList);
            }
            $participants[$id] = $participant;
        }

        return $participants;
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
