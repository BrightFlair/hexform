<?php
namespace HexForm\Test\Endpoint;

use DateTimeImmutable;
use DateTimeInterface;
use HexForm\Endpoint\Endpoint;
use PHPUnit\Framework\TestCase;

class EndpointTest extends TestCase {
	private const string TEST_ENDPOINT_ID = "endpoint-1";
	private const string TEST_USER_ID = "user-1";
	private const string TEST_CODE = "form-code";
	private const string TEST_TITLE = "Contact form";
	private const string TEST_CLIENT_HOST = "https://example.com";

	public function testGetActionUrl():void {
		$sut = $this->createEndpoint();

		self::assertSame("https://hexform.io/f/$sut->code", $sut->getActionUrl());
	}

	public function testGetLastSubmittedDisplay():void {
		$sut = $this->createEndpoint(
			lastSubmitted: new DateTimeImmutable("2026-08-07 14:35:00"),
		);

		self::assertSame("7 Aug 2026, 14:35", $sut->getLastSubmittedDisplay());
	}

	public function testGetLastSubmittedDisplay_withoutSubmission():void {
		$sut = $this->createEndpoint();

		self::assertSame("Never", $sut->getLastSubmittedDisplay());
	}

	public function testGetRetentionValue():void {
		$sut = $this->createEndpoint(retentionMonths: 6);

		self::assertSame((string)$sut->retentionMonths, $sut->getRetentionValue());
	}

	public function testGetRetentionValue_withoutLimit():void {
		$sut = $this->createEndpoint();

		self::assertSame("forever", $sut->getRetentionValue());
	}

	public function testGetIgnoredKeyList():void {
		$sut = $this->createEndpoint(ignoredKeys: " do,csrf-token, ,__component ");

		self::assertSame(
			["do", "csrf-token", "__component"],
			$sut->getIgnoredKeyList(),
		);
	}

	public function testEnabledForwarders():void {
		$sut = $this->createEndpoint(enabledForwarders: "email,slack");

		self::assertSame(["email", "slack"], $sut->getEnabledForwarderList());
		self::assertTrue($sut->hasForwarder("email"));
		self::assertFalse($sut->hasForwarder("webhook"));
	}

	#[\PHPUnit\Framework\Attributes\DataProvider("returnAddresses")]
	public function testReturnAddress(?string $confirmation, ?string $referer, string $expected):void {
		self::assertSame($expected,
			$this->createEndpoint(confirmationUrl: $confirmation)->getReturnAddress($referer, "https://example.com"));
	}

	public static function returnAddresses():array {
		return [
			["?thanks", "https://example.com/contact", "https://example.com/contact?thanks"],
			["?thanks", "https://example.com/contact?old=1#form", "https://example.com/contact?thanks"],
			["?thanks", null, "https://example.com?thanks"],
			["?thanks", "", "https://example.com?thanks"],
			["/thanks", "https://example.com/contact", "https://example.com/thanks"],
			["thanks", "https://example.com/forms/contact", "https://example.com/forms/thanks"],
			["https://other.test/done", "https://example.com/contact", "https://other.test/done"],
			[null, "https://example.com/contact", "https://example.com"],
			["", null, "https://example.com"],
		];
	}

	#[\PHPUnit\Framework\Attributes\DataProvider("origins")]
	public function testAuthorisedOrigins(?string $origin, bool $allowed):void {
		self::assertSame($allowed, $this->createEndpoint()->allowsOrigin($origin));
	}

	public static function origins():array {
		return [
			["https://example.com", true], ["http://example.com:8080", true],
			["https://deep.forms.example.com", true], ["https://EXAMPLE.COM", true],
			[null, false], ["", false], ["null", false],
			["https://other.com", false], ["https://badexample.com", false],
			["https://example.com.evil.test", false], ["https://example.com@evil.test", false],
			["example.com", false], ["https://example.com/path", false],
		];
	}

	#[\PHPUnit\Framework\Attributes\DataProvider("clientHostLists")]
	public function testMultipleClientHosts(string $hosts, ?string $origin, bool $allowed):void {
		self::assertSame($allowed, $this->createEndpoint(clientHost: $hosts)->allowsOrigin($origin));
	}

	public static function clientHostLists():array {
		return [
			"production" => ["https://example.com; http://localhost:3000", "https://example.com", true],
			"localhost" => ["https://example.com; http://localhost:3000", "http://localhost:5173", true],
			"local IP" => ["https://example.com; http://127.0.0.1:3000", "http://127.0.0.1:8080", true],
			"subdomain" => ["https://example.com; http://localhost", "http://forms.example.com:8080", true],
			"case" => ["https://EXAMPLE.COM; http://LOCALHOST", "https://localhost:8443", true],
			"empty entries" => [" ; https://example.com ; ; http://localhost ; ", "http://localhost:3000", true],
			"unlisted localhost" => ["https://example.com", "http://localhost:3000", false],
			"unlisted host" => ["https://example.com; http://localhost", "https://other.test", false],
			"prefix spoof" => ["https://example.com; http://localhost", "https://badexample.com", false],
			"suffix spoof" => ["https://example.com; http://localhost", "http://localhost.evil.test", false],
			"missing" => ["https://example.com; http://localhost", null, false],
			"opaque" => ["https://example.com; http://localhost", "null", false],
			"malformed origin" => ["https://example.com; http://localhost", "http://localhost/path", false],
			"empty list" => [" ; ; ", "https://example.com", false],
			"invalid entry" => ["not a URL; http://localhost", "https://example.com", false],
		];
	}

	#[\PHPUnit\Framework\Attributes\DataProvider("incomingReturnAddresses")]
	public function testReturnToMatchingIncomingOrigin(
		?string $confirmation, ?string $referer, string $origin, string $expected,
	):void {
		$sut = $this->createEndpoint(
			clientHost: "https://example.com; http://localhost:3000",
			confirmationUrl: $confirmation,
		);
		self::assertSame($expected, $sut->getReturnAddress($referer, $origin));
	}

	public static function incomingReturnAddresses():array {
		return [
			"production" => [null, null, "https://example.com", "https://example.com"],
			"localhost" => [null, null, "http://localhost:5173", "http://localhost:5173"],
			"subdomain" => ["", "https://example.com/contact", "http://forms.example.com:8080", "http://forms.example.com:8080"],
			"query with referer" => ["?thanks", "http://localhost:5173/contact?old=1", "http://localhost:5173", "http://localhost:5173/contact?thanks"],
			"query without referer" => ["?thanks", null, "http://localhost:5173", "http://localhost:5173?thanks"],
			"empty referer" => ["?thanks", "", "http://localhost:5173", "http://localhost:5173?thanks"],
			"relative path" => ["/thanks", null, "http://localhost:5173", "http://localhost:5173/thanks"],
			"absolute URL" => ["https://other.test/done", null, "http://localhost:5173", "https://other.test/done"],
		];
	}

	public function testUnlistedOriginCannotBeUsedAsReturnAddress():void {
		$this->expectException(\InvalidArgumentException::class);
		$this->createEndpoint()->getReturnAddress(null, "https://other.test");
	}

	private function createEndpoint(
		string $id = self::TEST_ENDPOINT_ID,
		string $userId = self::TEST_USER_ID,
		string $code = self::TEST_CODE,
		string $title = self::TEST_TITLE,
		string $clientHost = self::TEST_CLIENT_HOST,
		?string $confirmationUrl = null,
		bool $junkDetection = true,
		?string $junkFieldName = "company",
		?string $mainField = null,
		?string $submitterIdentityField = null,
		?int $retentionMonths = null,
		int $maximumSubmissionsPerMonth = 50,
		?string $forwarderUrl = null,
		string $ignoredKeys = Endpoint::DEFAULT_IGNORED_KEYS,
		int $submissionCount = 3,
		?DateTimeInterface $lastSubmitted = null,
		string $enabledForwarders = Endpoint::DEFAULT_ENABLED_FORWARDERS,
	):Endpoint {
		return new Endpoint(
			$id,
			$userId,
			$code,
			$title,
			$clientHost,
			$confirmationUrl,
			$junkDetection,
			$junkFieldName,
			$mainField,
			$submitterIdentityField,
			$retentionMonths,
			$maximumSubmissionsPerMonth,
			$forwarderUrl,
			$ignoredKeys,
			$submissionCount,
			$lastSubmitted,
			$enabledForwarders,
		);
	}
}
