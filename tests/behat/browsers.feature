@message @message_webpush
Feature: Browser notifications
  In order to get notifications when Moodle is not open
  As a student
  I need to see and manage the browsers that get my notifications

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | student1 | Amina     | Odhiambo | student1@example.com |
      | student2 | Youssef   | Benali   | student2@example.com |
    And the following config values are set as admin:
      | staledays | 3 | message_webpush |
    And I log in as "admin"
    And I navigate to "Messaging > Notification settings" in site administration
    And I set the field "webpush" to "1"
    And I press "Save changes"
    And I log out

  Scenario: A student with no browsers is told how to start
    When I log in as "student1"
    And I visit "/message/output/webpush/devices.php"
    Then I should see "Browser notifications" in the "h2" "css_element"
    And I should see "No browsers yet"
    And I should see "This page needs JavaScript"

  Scenario: A student removes a browser they no longer use
    Given the following "message_webpush > browsers" exist:
      | user     | label             | timeacked  |
      | student1 | Firefox / Linux   | 1764320000 |
      | student1 | Chrome / Android  | 0          |
      | student2 | Safari / macOS    | 0          |
    When I log in as "student1"
    And I visit "/message/output/webpush/devices.php"
    Then I should see "Firefox / Linux" in the "#message_webpush-browsers" "css_element"
    And I should see "Not yet" in the "Chrome / Android" "table_row"
    And I should not see "Safari / macOS"
    When I click on "Remove" "button" in the "Chrome / Android" "table_row"
    Then I should see "The browser was removed"
    And I should not see "Chrome / Android"
    And I should see "Firefox / Linux"

  Scenario: A browser that stopped confirming is marked
    Given the following "message_webpush > browsers" exist:
      | user     | label           | pendingsince |
      | student1 | Edge / Windows  | 1000         |
    When I log in as "student1"
    And I visit "/message/output/webpush/devices.php"
    Then I should see "Not confirmed for over 3 days" in the "Edge / Windows" "table_row"

  Scenario: The browsers page is linked from notification preferences
    When I log in as "student1"
    And I follow "Preferences" in the user menu
    And I click on "Notification preferences" "link" in the "#page-content" "css_element"
    Then "Browser notifications" "text" should exist

  @javascript @accessibility
  Scenario: The browsers page meets accessibility standards
    Given the following "message_webpush > browsers" exist:
      | user     | label            |
      | student1 | Firefox / Linux  |
    When I log in as "student1"
    And I visit "/message/output/webpush/devices.php"
    Then I should see "Firefox / Linux"
    And the page should meet accessibility standards
