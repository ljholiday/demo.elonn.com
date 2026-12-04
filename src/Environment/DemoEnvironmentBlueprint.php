<?php

declare(strict_types=1);

namespace App\Environment;

/**
 * The fabricated demo population, as data only -- this class has no Service/database access
 * of its own. "Fabricating content and staging member interactions is explicitly permitted.
 * Fabricating platform functionality is not" (explicit instruction): every account,
 * community, event, document and message here is fiction, but each is applied through its
 * owning Service's own real operation (see DemoEnvironmentProvisioner), so it is discoverable
 * through ordinary member search exactly like real content.
 *
 * This is a PERSISTENT population, not a fixture reset between runs: "The demonstration
 * environment should be persistent. Its members, relationships, conversations, communities
 * and documents should accumulate history and develop into a believable social world"
 * (explicit instruction). DemoEnvironmentProvisioner only ever adds what is missing; nothing
 * here is torn down and reapplied.
 *
 * Geographic content stays real: event locations below are genuine, geocodable Seattle
 * addresses (so a live maps.nearby search actually finds them), per the explicit instruction
 * that only the *social graph* around real places is fabricated, never the places themselves.
 *
 * social.elonn.local's own createEvent() already mints one conversation per event
 * automatically (src/Event.php's createEventConversation(), confirmed by direct code read) --
 * so each event below carries its own conversation content directly (an opening message, used
 * as the event's own `body` at creation, plus later replies posted into that same
 * auto-created conversation) rather than a separate, invented community-wide thread.
 *
 * Every fabricated account uses the `demo.` email tag so a future, explicitly-approved
 * maintenance pass can recognize exactly this population and never touch an unrelated real
 * member.
 */
final class DemoEnvironmentBlueprint
{
    public const EMAIL_DOMAIN = 'demo.elonn.com';

    /** @return array{demo_member: array<string,mixed>, supporting_members: list<array<string,mixed>>} */
    public static function members(): array
    {
        return [
            'demo_member' => [
                'email' => 'demo.member@' . self::EMAIL_DOMAIN,
                'display_name' => 'Jordan Reyes',
                'interests' => ['coffee', 'hiking', 'live music'],
            ],
            'supporting_members' => [
                [
                    'email' => 'demo.avery@' . self::EMAIL_DOMAIN,
                    'display_name' => 'Avery Chen',
                    'interests' => ['coffee', 'photography'],
                ],
                [
                    'email' => 'demo.sam@' . self::EMAIL_DOMAIN,
                    'display_name' => 'Sam Okafor',
                    'interests' => ['hiking', 'board games'],
                ],
                [
                    'email' => 'demo.priya@' . self::EMAIL_DOMAIN,
                    'display_name' => 'Priya Nair',
                    'interests' => ['live music', 'cooking'],
                ],
                [
                    'email' => 'demo.marcus@' . self::EMAIL_DOMAIN,
                    'display_name' => 'Marcus Webb',
                    'interests' => ['coffee', 'cycling'],
                ],
            ],
        ];
    }

    /** @return list<array<string,mixed>> */
    public static function communities(): array
    {
        return [
            [
                'ref' => 'community.seattle_explorers',
                'name' => 'Seattle Explorers',
                'description' => 'For anyone who loves discovering new corners of Seattle -- '
                    . 'coffee shops, viewpoints, hikes, and the people who show up for them.',
                'creator_ref' => 'demo_member',
            ],
        ];
    }

    /**
     * Each event's `initial_message` becomes its own auto-created conversation's first
     * message (createEvent()'s own `body` field); `replies` are posted afterward, by other
     * members, into that same conversation.
     *
     * @return list<array<string,mixed>>
     */
    public static function events(): array
    {
        return [
            [
                'ref' => 'event.pike_place_coffee_crawl',
                'community_ref' => 'community.seattle_explorers',
                'title' => 'Saturday Coffee Crawl: Pike Place',
                'location_name' => 'Storyville Coffee',
                'address' => '94 Pike St #34, Seattle, WA 98101',
                'organizer_ref' => 'demo.avery',
                'initial_message' => "Anyone up for a coffee crawl through Pike Place this Saturday? "
                    . "I'm thinking Storyville first, then we wander.",
                'replies' => [
                    ['sender_ref' => 'demo.marcus', 'text' => "I'm in. Storyville's cortado is worth the walk alone."],
                ],
            ],
            [
                'ref' => 'event.discovery_park_hike',
                'community_ref' => 'community.seattle_explorers',
                'title' => 'Sunday Morning Hike: Discovery Park',
                'location_name' => 'Discovery Park',
                'address' => '3801 Discovery Park Blvd, Seattle, WA 98199',
                'organizer_ref' => 'demo.sam',
                'initial_message' => 'Easy loop trail, great views of the Sound. Meet at the main parking lot.',
                'replies' => [
                    ['sender_ref' => 'demo.priya', 'text' => "Same time next week? I heard the trail's clear now."],
                ],
            ],
        ];
    }

    /** @return list<array<string,mixed>> */
    public static function documents(): array
    {
        return [
            [
                'author_ref' => 'demo.avery',
                'title' => 'Favorite coffee shops in Seattle',
                'body' => "A running list, updated as we find new ones:\n\n"
                    . "- Storyville Coffee, Pike Place -- best view, great cortado\n"
                    . "- Milstead & Co, Wallingford -- single-origin pour-overs\n"
                    . "- Ghost Note Coffee, Belltown -- quiet, good for working",
            ],
        ];
    }
}
