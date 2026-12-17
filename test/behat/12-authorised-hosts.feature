@javascript
Feature: Accept submissions only from authorised hosts
	Scenario Outline: Reject untrusted origins before storing data
		Given I have an endpoint named "Contact form"
		When a request from origin "<origin>" uses method "POST" for endpoint "Contact form"
		Then the submission response status should be 403
		And the endpoint "Contact form" should have 0 stored submissions
		Examples:
			| origin                        |
			| missing                       |
			| null                          |
			| https://other.com             |
			| https://badexample.com        |
			| https://example.com.evil.test  |

	Scenario Outline: Accept host and subdomains regardless of scheme or port
		Given I have an endpoint named "Contact form"
		When a request from origin "<origin>" uses method "POST" for endpoint "Contact form"
		Then the submission response status should be 303
		And the origin response should allow "<origin>"
		And the endpoint "Contact form" should have 1 stored submissions
		Examples:
			| origin                         |
			| https://example.com            |
			| http://forms.example.com:8080  |

	Scenario: Preflight grants permission without storing a submission
		Given I have an endpoint named "Contact form"
		When a request from origin "https://example.com" uses method "OPTIONS" for endpoint "Contact form"
		Then the submission response status should be 204
		And the origin response should allow "https://example.com"
		And the endpoint "Contact form" should have 0 stored submissions
