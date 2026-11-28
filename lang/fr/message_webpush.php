<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * French strings.
 *
 * @package    message_webpush
 * @copyright  2026 DevLMS
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['allbrowsers'] = 'Tous vos navigateurs';
$string['backtopreferences'] = 'Retour aux préférences de notification';
$string['browser'] = 'Navigateur';
$string['browsercount'] = 'Navigateurs avec les notifications activées : {$a}';
$string['browserremoved'] = 'Le navigateur a été retiré. Il ne reçoit plus vos notifications.';
$string['browsers'] = 'Notifications du navigateur';
$string['denied'] = 'Les notifications de ce site sont bloquées dans ce navigateur. Autorisez-les dans les paramètres du site du navigateur (l\'icône à côté de l\'adresse), puis rechargez cette page.';
$string['extrahosts'] = 'Autres services push';
$string['extrahosts_desc'] = 'Le site n\'envoie qu\'aux services push des principaux navigateurs : {$a}. Si un navigateur dont vos utilisateurs ont besoin en utilise un autre, ajoutez son nom d\'hôte ici, un par ligne. Un *. au début autorise ses sous-domaines.';
$string['failed'] = 'Un problème est survenu dans ce navigateur. Rechargez la page et réessayez.';
$string['insecure'] = 'Les navigateurs n\'autorisent les notifications que sur les sites en HTTPS.';
$string['intro'] = 'Recevez vos notifications en fenêtres de votre navigateur, même quand Moodle n\'est pas ouvert. Pas encore sur iPhone ni iPad.';
$string['keysready'] = 'Les clés push du site sont prêtes.';
$string['lastconfirmed'] = 'Dernière confirmation';
$string['managebrowsers'] = 'Gérer les navigateurs';
$string['nobrowsers'] = 'Aucun navigateur pour l\'instant. Ouvrez cette page dans chaque navigateur où vous voulez les notifications et activez-les là.';
$string['nojs'] = 'Cette page a besoin de JavaScript pour activer les notifications dans ce navigateur.';
$string['nokeys'] = 'PHP sur ce serveur ne peut pas créer les clés P-256 nécessaires aux notifications du navigateur (extension OpenSSL sans courbes elliptiques, ou sans configuration OpenSSL). Les utilisateurs ne peuvent pas les activer tant que ce n\'est pas possible.';
$string['nokeysuser'] = 'Les notifications du navigateur ne sont pas encore prêtes sur ce site. Votre administrateur en voit la raison.';
$string['nothttps'] = 'Ce site n\'est pas en HTTPS, les navigateurs n\'autoriseront donc pas les notifications.';
$string['notyet'] = 'Pas encore';
$string['pluginname'] = 'Notifications du navigateur';
$string['privacy:metadata:pushservice'] = 'Les notifications sont envoyées, chiffrées, au service push du navigateur (Google pour Chrome et Edge sur Android, Mozilla pour Firefox, Microsoft pour Edge sur Windows, Apple pour Safari), qui les transmet au navigateur. Le service push ne peut pas les lire.';
$string['privacy:metadata:pushservice:endpoint'] = 'L\'adresse que le service push a donnée au navigateur.';
$string['privacy:metadata:pushservice:message'] = 'La notification, chiffrée pour que seul le navigateur puisse la lire.';
$string['privacy:metadata:subs'] = 'Navigateurs dans lesquels l\'utilisateur a activé les notifications.';
$string['privacy:metadata:subs:endpoint'] = 'L\'adresse du service push du navigateur.';
$string['privacy:metadata:subs:keys'] = 'Les clés données par le navigateur pour chiffrer les notifications qui lui sont destinées.';
$string['privacy:metadata:subs:label'] = 'Le navigateur et le système, par exemple Chrome sur Windows.';
$string['privacy:metadata:subs:timeacked'] = 'Quand le navigateur a confirmé pour la dernière fois avoir affiché une notification.';
$string['privacy:metadata:subs:timecreated'] = 'Quand l\'utilisateur a activé les notifications dans le navigateur.';
$string['privacy:metadata:subs:userid'] = 'L\'utilisateur.';
$string['quiet'] = 'Aucune confirmation depuis plus de {$a} jours';
$string['quiethelp'] = 'Un navigateur confirme chaque notification qu\'il affiche. Quand un navigateur n\'en a confirmé aucune depuis plus de {$a} jours (il est peut-être désinstallé ou jamais ouvert), il ne compte plus, et le hub de notifications vous envoie vos notifications autrement. Il compte de nouveau dès qu\'il en affiche une.';
$string['remove'] = 'Retirer';
$string['shareddevice'] = 'N\'activez ceci que dans votre propre navigateur. Toute personne utilisant ce profil de navigateur verra vos notifications.';
$string['siteoff'] = 'Les notifications du navigateur sont désactivées sur ce site.';
$string['staledays'] = 'Ne plus compter un navigateur après';
$string['staledays_desc'] = 'Nombre de jours sans confirmation avant qu\'un navigateur ne compte plus comme configuré. Le hub de notifications utilise alors le canal suivant. Un service push accepte une notification même quand le navigateur est fermé : c\'est ainsi que le site sait qu\'un navigateur n\'est plus utilisé.';
$string['status'] = 'État';
$string['thisbrowser'] = 'Ce navigateur';
$string['thisoff'] = 'Les notifications sont désactivées dans ce navigateur.';
$string['thison'] = 'Les notifications sont activées dans ce navigateur.';
$string['trybrowsers'] = 'Activez-les dans votre propre navigateur';
$string['turnedon'] = 'Activé le';
$string['turnoff'] = 'Désactiver dans ce navigateur';
$string['turnon'] = 'Activer dans ce navigateur';
$string['unknownbrowser'] = 'Un navigateur';
$string['unsupported'] = 'Ce navigateur ne peut pas afficher les notifications des sites web. Essayez un Chrome, Edge, Firefox ou Safari récent.';
