select
	id,
	email,
	subscriptionPlan,
	onboardingCompleted
from
	User
where
	id = ?
limit 1
