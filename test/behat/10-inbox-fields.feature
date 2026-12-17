@javascript
Feature: Default inbox fields
	Scenario: Blank settings use email and message
		Given I have an endpoint named "Contact form"
		And the endpoint "Contact form" uses preview fields "" and ""
		And the endpoint "Contact form" has received a submission from "default@example.com" saying "Default preview"
		And I am signed in
		When I open the inbox for endpoint "Contact form"
		Then the message list should contain "default@example.com"
		And the message list should contain "Default preview"

	Scenario: Explicit settings take precedence over defaults
		Given I have an endpoint named "Contact form"
		And the endpoint "Contact form" uses preview fields "sender" and "body"
		And the endpoint "Contact form" has received a submission from "default@example.com" saying "Default preview"
		And I am signed in
		When I open the inbox for endpoint "Contact form"
		Then the message list should contain "Unknown"
		And the message list should contain "No preview configured"
