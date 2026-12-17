@javascript
Feature: Relative confirmation addresses
	Scenario Outline: Resolve the return address against the submitting page
		Given I have an endpoint named "Contact form"
		And the endpoint "Contact form" returns to "<address>"
		When someone submits to "Contact form" from referring page "<referer>"
		Then the submission response should redirect to "<expected>"
		Examples:
			| address                 | referer                              | expected                          |
			| ?thanks                 | https://example.com/contact          | https://example.com/contact?thanks |
			| ?thanks                 | https://example.com/contact?old=1    | https://example.com/contact?thanks |
			| ?thanks                 | missing                              | https://example.com?thanks         |
			| /thanks                 | https://example.com/contact          | https://example.com/thanks         |
			| https://other.test/done  | https://example.com/contact          | https://other.test/done            |

	Scenario: Save a query-only confirmation address through endpoint settings
		Given I have an endpoint named "Contact form"
		And I am signed in
		When I configure the endpoint "Contact form"
		And I fill in "confirmationUrl" with "?thanks"
		And I press "Save changes"
		Then the confirmation address for "Contact form" should be "?thanks"
