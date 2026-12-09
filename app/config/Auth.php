<?php
declare(strict_types=1);

namespace app\config;

use Flight;

/**
 * Authentification et autorisation côté serveur (étapes 1, B1 et B2).
 *
 * Contrat du TODO : la session porte l'identité de la forme
 *   $_SESSION['user'] = ['id' => int, 'login' => string, 'role' => 'UTILISATEUR'|'GESTIONNAIRE']
 * et le rôle n'est jamais lu depuis une donnée envoyée par le navigateur (RG09).
 */
final class Auth
{
	/** RG07 : la session expire après 30 minutes d'inactivité. */
	public const DUREE_INACTIVITE = 1800;

	private const CLE_UTILISATEUR = 'user';
	private const CLE_ACTIVITE = 'derniere_activite';

	/**
	 * Ouvre la session si nécessaire, avec un cookie HttpOnly et SameSite (RG07).
	 */
	public static function demarrerSession(): void
	{
		if (session_status() === PHP_SESSION_ACTIVE) {
			return;
		}

		session_set_cookie_params([
			'lifetime' => 0,
			'path'     => '/',
			'httponly' => true,
			'secure'   => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== '' && $_SERVER['HTTPS'] !== 'off',
			'samesite' => 'Lax',
		]);

		session_start();
	}

	/**
	 * Utilisateur connecté, ou null.
	 *
	 * @return array<string,mixed>|null
	 */
	public static function user(): ?array
	{
		self::demarrerSession();

		if (isset($_SESSION[self::CLE_UTILISATEUR]) === false) {
			return null;
		}
		if (is_array($_SESSION[self::CLE_UTILISATEUR]) === false) {
			return null;
		}

		return $_SESSION[self::CLE_UTILISATEUR];
	}

	/**
	 * Y a-t-il une session ouverte ?
	 */
	public static function estConnecte(): bool
	{
		return self::user() !== null;
	}

	/**
	 * Ouvre la session de l'utilisateur authentifié.
	 */
	public static function connecter(int $id, string $login, string $role): void
	{
		self::demarrerSession();

		// RG07 : nouvel identifiant de session à la connexion.
		session_regenerate_id(true);

		$_SESSION[self::CLE_UTILISATEUR] = [
			'id'    => $id,
			'login' => $login,
			'role'  => $role,
		];
		$_SESSION[self::CLE_ACTIVITE] = time();
	}

	/**
	 * Ferme la session et efface ses données.
	 */
	public static function deconnecter(): void
	{
		self::demarrerSession();

		$_SESSION = [];
		session_destroy();
	}

	/**
	 * RG07 : ferme la session si elle est inactive depuis plus de 30 minutes.
	 * Sinon, enregistre l'activité du moment.
	 *
	 * @return bool true si la session vient d'expirer
	 */
	public static function verifierInactivite(): bool
	{
		self::demarrerSession();

		if (self::estConnecte() === false) {
			return false;
		}

		$derniereActivite = isset($_SESSION[self::CLE_ACTIVITE]) ? (int) $_SESSION[self::CLE_ACTIVITE] : 0;

		if ($derniereActivite > 0 && (time() - $derniereActivite) > self::DUREE_INACTIVITE) {
			self::deconnecter();
			return true;
		}

		$_SESSION[self::CLE_ACTIVITE] = time();
		return false;
	}

	/**
	 * Exige une connexion, sinon redirection vers /login.
	 */
	public static function requireLogin(): void
	{
		if (self::estConnecte() === false) {
			Flight::redirect('/login');
		}
	}

	/**
	 * Exige un rôle, sinon page 403 (RG08).
	 */
	public static function requireRole(string $role): void
	{
		$utilisateur = self::user();
		if ($utilisateur !== null && (string) ($utilisateur['role'] ?? '') === $role) {
			return;
		}

		self::refuser();
	}

	/**
	 * Répond 403 avec la page d'erreur, puis arrête le traitement.
	 */
	public static function refuser(): void
	{
		http_response_code(403);

		if (class_exists('\\Flight') === true) {
			Flight::app()->render('errors/403');
		}

		exit;
	}
}
