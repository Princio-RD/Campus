<?php
declare(strict_types=1);

namespace app\middlewares;

use app\config\Auth;
use flight\Engine;

/**
 * Filtre global exécuté avant le routage (RG08).
 *
 * - toute page hors /login exige une session ouverte, sinon redirection ;
 * - une session inactive depuis plus de 30 minutes est fermée (RG07) ;
 * - l'activité est horodatée à chaque requête, ce qui prolonge la session.
 */
class AuthMiddleware
{
	/** Pages accessibles sans être connecté. */
	private const PAGES_PUBLIQUES = ['/login'];

	/** @var Engine */
	protected $app;

	public function __construct($app)
	{
		$this->app = $app;
	}

	public function before(array $params = []): void
	{
		Auth::demarrerSession();

		$expiree = Auth::verifierInactivite();

		if (in_array($this->cheminDemande(), self::PAGES_PUBLIQUES, true) === true) {
			return;
		}

		if ($expiree === true || Auth::estConnecte() === false) {
			$this->app->redirect($expiree === true ? '/login?expire=1' : '/login');
		}
	}

	/**
	 * Chemin demandé, sans query string ni slash final.
	 */
	private function cheminDemande(): string
	{
		$requete = $this->app->request();
		$url = isset($requete->url) ? (string) $requete->url : '/';
		$chemin = rtrim('/' . ltrim($url, '/'), '/');

		return $chemin === '' ? '/' : $chemin;
	}
}
