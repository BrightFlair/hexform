<?php
namespace HexForm\User;

use Authwave\User as AuthUser;
use GT\Database\Query\QueryCollection;
use GT\Database\Result\Row;
use InvalidArgumentException;

readonly class UserRepository {
	public function __construct(
		private QueryCollection $db,
	) {}

	public function fromAuthwaveUser(AuthUser $authUser):User {
		if($user = $this->getById($authUser->id)) {
			return $user;
		}

		$this->db->insert("create", [
			"id" => $authUser->id,
			"email" => $authUser->email,
		]);

		return $this->getById($authUser->id);
	}

	public function getById(string $id):?User {
		return $this->rowToUser($this->db->fetch("getById", $id));
	}

	public function setSubscriptionPlan(User $user, ?string $plan):void {
		if($plan !== null && !in_array($plan, ["free", "developer", "enterprise"], true)) {
			throw new InvalidArgumentException("Unknown subscription plan: $plan");
		}

		$this->db->update("setSubscriptionPlan", [
			"id" => $user->id,
			"subscriptionPlan" => $plan,
		]);
	}

	public function completeOnboarding(User $user):void {
		$this->db->update("completeOnboarding", $user->id);
	}

	private function rowToUser(?Row $row):?User {
		if(!$row) {
			return null;
		}

		return new User(
			$row->getString("id"),
			$row->getString("email"),
			$row->getString("subscriptionPlan"),
			$row->getBool("onboardingCompleted"),
		);
	}
}
