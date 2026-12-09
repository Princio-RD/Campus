<?php
declare(strict_types=1);

namespace app\controllers;

use app\config\Auth;
use app\models\Utilisateur;
use flight\Engine;

/**
 * Connexion et déconnexion (étape 1, B1).
 *
 * Le contrôleur ne contient que la logique : validation des champs,
 * vérification du mot de passe, refus des comptes inactifs, session.
 * Les requêtes SQL sont dans app\models\Utilisateur, la session dans
 * app\config\Auth, l'affichage dans app/views/auth/login.php.
 */
class AuthController
{
	/** Message unique d'échec : identique que le login existe ou non (RG05). */
	private const MESSAGE_ECHEC = 'Identifiant ou mot de passe incorrect.';

	/** @var Engine */
	protected $app;

	public function __construct($app)
	{
		$this->app = $app;
	}

	/**
	 * GET /login : affiche le formulaire, sauf si l'on est déjà connecté.
	 */
	public function afficherLogin()
	{
		if (Auth::estConnecte() === true) {
			$this->app->redirect('/');
			return;
		}

		$erreur = null;
		if (isset($_GET['expire']) === true) {
			$erreur = 'Votre session a expiré après 30 minutes d\'inactivité. Veuillez vous reconnecter.';
		}

		$this->app->render('auth/login', [
			'login'  => '',
			'erreur' => $erreur,
		]);
	}

	/**
	 * POST /login : vérifie les identifiants puis ouvre la session.
	 */
	public function traiterLogin()
	{
		$donnees = $this->app->request()->data;
		$login = trim((string) $donnees->get('login', ''));
		$motDePasse = (string) $donnees->get('mot_de_passe', '');

		if ($login === '' || $motDePasse === '') {
			$this->app->render('auth/login', [
				'login'  => $login,
				'erreur' => 'Veuillez saisir votre identifiant et votre mot de passe.',
			]);
			return;
		}

		$utilisateur = (new Utilisateur($this->app->db()))->parLogin($login);

		// RG03 : un compte inactif ne peut pas se connecter.
		// RG05 : même message pour un login inconnu et un mot de passe faux.
		$identifiantsValides = $utilisateur !== null
			&& (int) $utilisateur['actif'] === 1
			&& password_verify($motDePasse, (string) $utilisateur['mot_de_passe_hash']) === true;

		if ($identifiantsValides === false) {
			$this->app->render('auth/login', [
				'login'  => $login,
				'erreur' => self::MESSAGE_ECHEC,
			]);
			return;
		}

		Auth::connecter(
			(int) $utilisateur['id_utilisateur'],
			(string) $utilisateur['login'],
			(string) $utilisateur['role']
		);

		$this->app->redirect('/');
	}

	/**
	 * GET /logout : ferme la session.
	 */
	public function deconnexion()
	{
		Auth::deconnecter();

		$this->app->redirect('/login');
	}
}
