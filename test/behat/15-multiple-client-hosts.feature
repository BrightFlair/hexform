@javascript
Feature: Use one endpoint for production and local forms
	Scenario Outline: Accept each listed host and redirect to the incoming origin
		Given I have an endpoint named "Contact form"
		And the endpoint "Contact form" accepts client hosts " https://example.com ; ; http://localhost:3000 ; "
		When a request from origin "<origin>" uses method "POST" for endpoint "Contact form"
		Then the submission response status should be 303
		And the origin response should allow "<origin>"
		And the submission response should redirect to "<origin>"
		And the endpoint "Contact form" should have 1 stored submissions
		Examples:
			| origin                         |
			| https://example.com            |
			| http://localhost:5173          |
			| http://forms.example.com:8080  |

	Scenario Outline: Reject unlisted and missing origins without storing data
		Given I have an endpoint named "Contact form"
		And the endpoint "Contact form" accepts client hosts "https://example.com; http://localhost"
		When a request from origin "<origin>" uses method "POST" for endpoint "Contact form"
		Then the submission response status should be 403
		And the endpoint "Contact form" should have 0 stored submissions
		Examples:
			| origin                       |
			| missing                      |
			| https://other.test           |
			| http://localhost.evil.test   |

	Scenario: Local preflight does not create a submission
		Given I have an endpoint named "Contact form"
		And the endpoint "Contact form" accepts client hosts "https://example.com; http://localhost"
		When a request from origin "http://localhost:5173" uses method "OPTIONS" for endpoint "Contact form"
		Then the submission response status should be 204
		And the origin response should allow "http://localhost:5173"
		And the endpoint "Contact form" should have 0 stored submissions

	Scenario Outline: Resolve confirmation addresses using the submitting page or incoming origin
		Given I have an endpoint named "Contact form"
		And the endpoint "Contact form" accepts client hosts "https://example.com; http://localhost"
		And the endpoint "Contact form" returns to "<confirmation>"
		And the submitting page is "<referer>"
		When a request from origin "http://localhost:5173" uses method "POST" for endpoint "Contact form"
		Then the submission response should redirect to "<expected>"
		Examples:
			| confirmation            | referer                                 | expected                             |
			| ?thanks                 | http://localhost:5173/contact?old=1      | http://localhost:5173/contact?thanks  |
			| ?thanks                 | missing                                 | http://localhost:5173?thanks          |
			| /thanks                 | missing                                 | http://localhost:5173/thanks          |
			| https://other.test/done  | http://localhost:5173/contact            | https://other.test/done               |

	Scenario: Create an endpoint with multiple hosts
		Given I am signed in
		When I open "Endpoints" from app navigation
		And I follow "New endpoint"
		And I fill in "Title" with "Local and live"
		And I fill in "Client host" with "https://example.com; http://localhost:3000"
		And I press "Create endpoint"
		Then the endpoint named "Local and live" should store client hosts "https://example.com; http://localhost:3000"
		And I should see "Connect your form"

	Scenario: Save multiple hosts in endpoint settings
		Given I have an endpoint named "Contact form"
		And I am signed in
		When I configure the endpoint "Contact form"
		And I fill in "Client host" with "https://example.com; http://localhost:3000"
		And I press "Save changes"
		Then the endpoint named "Contact form" should store client hosts "https://example.com; http://localhost:3000"
		When I configure the endpoint "Contact form"
		Then the "Client host" field should contain "https://example.com; http://localhost:3000"
