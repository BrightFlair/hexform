@javascript
Feature: Hide the junk field in submission details
	Scenario: The configured junk field is absent from the displayed data
		Given I have an endpoint named "Contact form"
		When a bot submits "A spam message" to "Contact form" as "bot@example.com"
		And I am signed in
		And I open "Junk" from app navigation
		And I read the message from "bot@example.com"
		Then I should see "A spam message"
		And I should not see "Definitely a bot"
		And I should not see "company"
