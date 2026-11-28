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
 * Arabic strings.
 *
 * @package    message_webpush
 * @copyright  2026 DevLMS
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['allbrowsers'] = 'كل متصفحاتك';
$string['backtopreferences'] = 'العودة إلى تفضيلات الإشعارات';
$string['browser'] = 'المتصفح';
$string['browsercount'] = 'المتصفحات التي فُعّلت فيها الإشعارات: {$a}';
$string['browserremoved'] = 'أُزيل المتصفح. لن تصله إشعاراتك بعد الآن.';
$string['browsers'] = 'إشعارات المتصفح';
$string['denied'] = 'إشعارات هذا الموقع محظورة في هذا المتصفح. اسمح بها من إعدادات الموقع في المتصفح (الأيقونة بجانب العنوان)، ثم أعد تحميل هذه الصفحة.';
$string['extrahosts'] = 'خدمات دفع أخرى';
$string['extrahosts_desc'] = 'لا يرسل الموقع إلا إلى خدمات الدفع الخاصة بالمتصفحات الرئيسية: {$a}. إذا كان متصفح يحتاجه مستخدموك يستعمل خدمة أخرى، فأضف اسم مضيفها هنا، واحدًا في كل سطر. البادئة *. تسمح بنطاقاتها الفرعية.';
$string['failed'] = 'حدث خطأ في هذا المتصفح. أعد تحميل الصفحة وحاول مجددًا.';
$string['insecure'] = 'لا تسمح المتصفحات بالإشعارات إلا على المواقع التي تعمل عبر HTTPS.';
$string['intro'] = 'استقبل إشعاراتك كنوافذ منبثقة من متصفحك، حتى عندما لا يكون Moodle مفتوحًا. غير متاح بعد على iPhone وiPad.';
$string['keysready'] = 'مفاتيح الدفع الخاصة بالموقع جاهزة.';
$string['lastconfirmed'] = 'آخر تأكيد';
$string['managebrowsers'] = 'إدارة المتصفحات';
$string['nobrowsers'] = 'لا توجد متصفحات بعد. افتح هذه الصفحة في كل متصفح تريد أن تصلك فيه الإشعارات وفعّلها هناك.';
$string['nojs'] = 'تحتاج هذه الصفحة إلى JavaScript لتفعيل الإشعارات في هذا المتصفح.';
$string['nokeys'] = 'لا يستطيع PHP على هذا الخادم إنشاء مفاتيح P-256 التي تحتاجها إشعارات المتصفح (امتداد OpenSSL بلا منحنيات إهليلجية، أو بلا إعداد OpenSSL). لا يمكن للمستخدمين تفعيلها حتى يصبح ذلك ممكنًا.';
$string['nokeysuser'] = 'إشعارات المتصفح ليست جاهزة على هذا الموقع بعد. يرى مسؤول الموقع السبب.';
$string['nothttps'] = 'هذا الموقع لا يعمل عبر HTTPS، لذلك لن تسمح المتصفحات بالإشعارات.';
$string['notyet'] = 'ليس بعد';
$string['pluginname'] = 'إشعارات المتصفح';
$string['privacy:metadata:pushservice'] = 'تُرسل الإشعارات مشفّرة إلى خدمة الدفع الخاصة بالمتصفح (Google لـ Chrome وEdge على Android، وMozilla لـ Firefox، وMicrosoft لـ Edge على Windows، وApple لـ Safari)، التي توصلها إلى المتصفح. لا تستطيع خدمة الدفع قراءتها.';
$string['privacy:metadata:pushservice:endpoint'] = 'العنوان الذي أعطته خدمة الدفع للمتصفح.';
$string['privacy:metadata:pushservice:message'] = 'الإشعار، مشفّرًا بحيث لا يقرؤه إلا المتصفح.';
$string['privacy:metadata:subs'] = 'المتصفحات التي فعّل فيها المستخدم الإشعارات.';
$string['privacy:metadata:subs:endpoint'] = 'عنوان خدمة الدفع الخاص بالمتصفح.';
$string['privacy:metadata:subs:keys'] = 'المفاتيح التي أعطاها المتصفح لتشفير الإشعارات المرسلة إليه.';
$string['privacy:metadata:subs:label'] = 'المتصفح والنظام، مثل Chrome على Windows.';
$string['privacy:metadata:subs:timeacked'] = 'آخر مرة أكّد فيها المتصفح أنه عرض إشعارًا.';
$string['privacy:metadata:subs:timecreated'] = 'متى فعّل المستخدم الإشعارات في المتصفح.';
$string['privacy:metadata:subs:userid'] = 'المستخدم.';
$string['quiet'] = 'لا تأكيد منذ أكثر من {$a} أيام';
$string['quiethelp'] = 'يؤكد المتصفح كل إشعار يعرضه. إذا لم يؤكد المتصفح أي إشعار منذ أكثر من {$a} أيام (ربما أُزيل أو لم يُفتح)، فإنه لا يُحسب بعد ذلك، فيرسل مركز الإشعارات إشعاراتك بطريقة أخرى. ويُحسب من جديد بمجرد أن يعرض إشعارًا.';
$string['remove'] = 'إزالة';
$string['shareddevice'] = 'فعّل هذا في متصفحك الخاص فقط. كل من يستخدم ملف تعريف هذا المتصفح سيرى إشعاراتك.';
$string['siteoff'] = 'إشعارات المتصفح معطّلة على هذا الموقع.';
$string['staledays'] = 'التوقف عن احتساب المتصفح بعد';
$string['staledays_desc'] = 'عدد الأيام التي يمكن أن يمضيها المتصفح دون تأكيد أي إشعار قبل أن يتوقف احتسابه مُعدًّا. عندها يستخدم مركز الإشعارات القناة التالية. تقبل خدمة الدفع الإشعار حتى عندما يكون المتصفح مغلقًا، وبهذا يعرف الموقع أن المتصفح لم يعد مستخدمًا.';
$string['status'] = 'الحالة';
$string['thisbrowser'] = 'هذا المتصفح';
$string['thisoff'] = 'الإشعارات معطّلة في هذا المتصفح.';
$string['thison'] = 'الإشعارات مفعّلة في هذا المتصفح.';
$string['trybrowsers'] = 'فعّلها في متصفحك الخاص';
$string['turnedon'] = 'تاريخ التفعيل';
$string['turnoff'] = 'تعطيل في هذا المتصفح';
$string['turnon'] = 'تفعيل في هذا المتصفح';
$string['unknownbrowser'] = 'متصفح';
$string['unsupported'] = 'لا يستطيع هذا المتصفح عرض إشعارات المواقع. جرّب إصدارًا حديثًا من Chrome أو Edge أو Firefox أو Safari.';
