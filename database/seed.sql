-- ============================================================
-- The Big Picture — seed data
-- Import AFTER schema.sql.
-- Demo admin credentials are documented in README.md; change them immediately.
-- ============================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ------------------------------------------------------------
-- Editorial categories
-- ------------------------------------------------------------
INSERT INTO categories (id, name, slug, description, accent_color, display_order) VALUES
(1, 'Geography', 'geography', 'Landscapes, borders, resources and the physical forces that shape where people live.', '#3FA7A3', 1),
(2, 'History', 'history', 'The decisions, turning points and timelines that still echo in the present.', '#C98B5B', 2),
(3, 'Politics', 'politics', 'Power, institutions, elections and the machinery of governance.', '#7B8FD4', 3),
(4, 'Science', 'science', 'Climate, water, energy and the evidence behind how the planet works.', '#5BBF8A', 4),
(5, 'Culture', 'culture', 'Identity, language, food, faith and the human textures of a place.', '#D77FA1', 5),
(6, 'Economics', 'economics', 'Trade, money, infrastructure and the incentives that move nations.', '#D4A64A', 6),
(7, 'Conflict & Diplomacy', 'conflict-diplomacy', 'Wars, peace processes and the patient work of holding countries together.', '#C96A5B', 7);

-- ------------------------------------------------------------
-- Episodes
-- ------------------------------------------------------------
INSERT INTO episodes (id, category_id, episode_number, title, slug, short_description, summary, body, duration_seconds, publish_date, video_url, video_provider, thumbnail, featured, status, ai_disclosure, credits, seo_title, seo_description) VALUES
(1, 7, 1, 'The Border That Split a Family', 'the-border-that-split-a-family',
 'A single street in Cyprus has been divided for more than half a century. What does it take to live beside a line on a map?',
 'We walk the Green Line in Nicosia, where a ceasefire line drawn in 1963 became one of the world’s last divided capitals. Through one family’s courtyard, we trace how buffer zones reshape daily life, property and memory.',
 NULL, 902, '2026-07-04', NULL, 'youtube', 'assets/img/episodes/cyprus.svg', 0, 'published',
 NULL, 'Reporter: Amara Nwosu. Director of Photography: Jonas Lindqvist. Maps: The Big Picture Cartography Desk. Editor: Priya Raman.',
 'The Border That Split a Family | The Big Picture', 'Walk the Green Line in Nicosia and see how a ceasefire line redraws family life, property and memory in a divided capital.'),
(2, 4, 2, 'The River That Runs Backwards', 'the-river-that-runs-backwards',
 'Every monsoon, the Tonle Sap reverses direction. It is one of the great natural rhythms on Earth — and it is under pressure.',
 'Cambodia’s Tonle Sap lake swells and shrinks with the Mekong’s seasonal pulse, feeding millions of people. We explain the hydrology behind the reversal and what upstream dams, sand mining and a changing climate mean for the communities that depend on it.',
 NULL, 644, '2026-07-18', NULL, 'youtube', 'assets/img/episodes/tonle-sap.svg', 0, 'published',
 'AI tools were used for audio transcription and rough subtitle alignment. Every line was checked against the script by a human editor. No synthetic voices, presenters or footage appear in this film.',
 'Presenter: Sokha Meas. Producer: Daniel Okafor. Hydrology consultant: Dr. Lena Hartmann. Maps: The Big Picture Cartography Desk.',
 'The River That Runs Backwards | Tonle Sap Explained | The Big Picture', 'Why does the Tonle Sap reverse direction every year? A clear visual explainer on the Mekong’s pulse, its people and the pressures reshaping it.'),
(3, 3, 3, 'Who Owns the Arctic?', 'who-owns-the-arctic',
 'Eight states, one ocean, and a race to map the seabed. The scramble for the Arctic is quieter than headlines suggest — and more consequential.',
 'Melting sea ice has opened new shipping routes and exposed vast mineral and energy questions. We separate the law from the geopolitics: what the Law of the Sea allows, what the Arctic Council does, and why the region is not a legal free-for-all.',
 NULL, 1052, '2026-08-01', NULL, 'youtube', 'assets/img/episodes/arctic.svg', 0, 'published',
 NULL, 'Presenter: Ingrid Solberg. Research: Marcus Bell. Graphics: The Big Picture Data Studio. Fact-check: Hannah Adeyemi.',
 'Who Owns the Arctic? | Law, Ice and Geopolitics | The Big Picture', 'Eight nations, one ocean. Understand Arctic sovereignty, the Law of the Sea, new shipping routes and what is really at stake.'),
(4, 5, 4, 'Why Islands Become Microstates', 'why-islands-become-microstates',
 'Some of the world’s smallest countries are islands. That is not a coincidence — it is a story about distance, trade and sovereignty.',
 'From Tuvalu to Malta, small islands have turned isolation into statecraft. We explore how geography shapes economy, why sea level rise is an existential legal question, and what microstates teach us about power beyond size.',
 NULL, 708, '2026-08-15', NULL, 'youtube', 'assets/img/episodes/islands.svg', 0, 'published',
 NULL, 'Presenter: Leilani Tau. Producer: Amara Nwosu. Researcher: Tomás Ferreira. Editor: Priya Raman.',
 'Why Islands Become Microstates | The Big Picture', 'How do tiny islands become sovereign states? Explore distance, trade, sea-level diplomacy and the surprising power of microstates.'),
(5, 2, 5, 'The Map That Divided a Continent', 'the-map-that-divided-a-continent',
 'In 1884, European powers drew lines across Africa in a Berlin conference room. The consequences are still being negotiated today.',
 'The Berlin Conference did not single-handedly create every African border, but it set the rules of the game. We reconstruct the map, correct the myths, and follow how colonial boundaries became national ones — and where they still fracture.',
 NULL, 1150, '2026-08-29', NULL, 'youtube', 'assets/img/episodes/berlin.svg', 0, 'published',
 NULL, 'Presenter: Kwame Mensah. Research: Fatima Diallo. Historical consultant: Prof. Eleanor Whitfield. Animation: The Big Picture Cartography Desk.',
 'The Berlin Conference of 1884 Explained | The Big Picture', 'What really happened in Berlin in 1884? Separate myth from history and see how colonial map-making still shapes modern Africa.'),
(6, 6, 6, 'The Strait Where One-Fifth of the World’s Oil Passes', 'the-strait-where-one-fifth-of-the-worlds-oil-passes',
 'The Strait of Hormuz is 21 miles wide at its narrowest. A fifth of global petroleum moves through it. Here is how a chokepoint works.',
 'We break down the geography, shipping lanes and insurance markets behind the world’s most important energy corridor. Why do tankers take the risk, what alternatives exist, and what would a closure actually do to prices?',
 NULL, 920, '2026-09-12', NULL, 'youtube', 'assets/img/episodes/hormuz.svg', 0, 'published',
 NULL, 'Presenter: Nadia Rahman. Producer: Marcus Bell. Data: The Big Picture Data Studio. Shipping consultant: Capt. Peter Voss (ret.).',
 'The Strait of Hormuz Explained | Oil Chokepoints | The Big Picture', 'How the Strait of Hormuz moves a fifth of the world’s oil, who controls it, and what a disruption would mean for the global economy.'),
(7, 4, 7, 'Why the World’s Biggest Deserts Aren’t Where You Think', 'why-the-worlds-biggest-deserts-arent-where-you-think',
 'The Sahara is not the largest desert. Not even close. The answer depends on a definition most people get wrong.',
 'Deserts are defined by precipitation, not by sand or heat. We travel from Antarctica’s dry valleys to the Arctic polar desert and the fog-fed Atacama to explain the planet’s dry zones — and why the map in your head needs an update.',
 NULL, 834, '2026-09-26', NULL, 'youtube', 'assets/img/episodes/deserts.svg', 0, 'published',
 'AI-assisted animation previews were used during pre-production only. Final motion graphics were built and approved by our human animation team.',
 'Presenter: Dr. Sofia Marin. Research: Tomás Ferreira. Climate consultant: Dr. Lena Hartmann. Animation: The Big Picture Data Studio.',
 'Why the Biggest Deserts Aren’t Where You Think | The Big Picture', 'Antarctica is the world’s largest desert. Discover what really defines a desert and why the map in your head is probably wrong.'),
(8, 3, 8, 'How a City Becomes a Capital', 'how-a-city-becomes-a-capital',
 'Capitals are rarely chosen by accident. From planned cities to compromise towns, the map of power is always political.',
 'Why is Canberra in the middle of nowhere, why does Bolivia have two capitals, and why did Kazakhstan move its seat of government to the steppe? We trace the logic of capital placement and what happens when a country changes its mind.',
 NULL, 867, '2026-10-10', NULL, 'youtube', 'assets/img/episodes/capitals.svg', 0, 'published',
 NULL, 'Presenter: Daniel Okafor. Research: Fatima Diallo. Producer: Amara Nwosu. Maps: The Big Picture Cartography Desk.',
 'How a City Becomes a Capital | The Big Picture', 'Why are capitals where they are? Planned cities, compromise towns and the politics of moving a seat of government, explained.'),
(9, 2, 9, 'The Real Reason the Nile Matters', 'the-real-reason-the-nile-matters',
 'Eleven countries share the Nile. More than 250 million people depend on its basin. The story is bigger than any single dam.',
 'We follow the Nile from the Ethiopian highlands to the Mediterranean and explain the colonial-era treaties, the Grand Ethiopian Renaissance Dam, and the difficult arithmetic of water security for eleven nations.',
 NULL, 965, '2026-10-24', NULL, 'youtube', 'assets/img/episodes/nile.svg', 0, 'published',
 NULL, 'Presenter: Lina Habib. Producer: Kwame Mensah. Research: Fatima Diallo. Hydropolitics consultant: Dr. Yonas Bekele.',
 'The Nile River Explained: Dams, Treaties and Water Security | The Big Picture', 'Why the Nile matters to eleven countries, how colonial treaties still shape it, and what the GERD dispute is really about.'),
(10, 1, 10, 'Why Africa Has So Many Time Zones', 'why-africa-has-so-many-time-zones',
 'Africa spans more time zones than any other continent. The reason is not the sun. It is geography, history and a decision made in 1884.',
 'From UTC−1 in Cape Verde to UTC+3 in Somalia, Africa’s clocks are a map of colonial administration and post-colonial choice. We explain how standard time was imposed, where it does not match the sun, and why some countries want to change.',
 NULL, 756, '2026-11-07', NULL, 'youtube', 'assets/img/episodes/time-zones.svg', 0, 'published',
 NULL, 'Presenter: Kwame Mensah. Researcher: Tomás Ferreira. Animation: The Big Picture Data Studio. Fact-check: Hannah Adeyemi.',
 'Why Africa Has So Many Time Zones | The Big Picture', 'Africa spans more time zones than any other continent. See how colonial history and solar geography created its clocks.'),
(11, 1, 11, 'Why Kenya Looks Like This', 'why-kenya-looks-like-this',
 'A railway, a rift and a rainy highland. Kenya’s shape — and the way power sits inside it — is written in its geography.',
 'Kenya is not a random outline on a map. From the Uganda Railway that pulled Nairobi into existence to the fertile highlands that hold most of the population, we trace how terrain and colonial infrastructure still structure the country’s politics and economy.',
 '<p>Kenya’s borders were fixed by diplomacy, but its internal geography was built by geology. The East African Rift cut a 6,000-kilometre seam through the region, lifting the highlands on either side and leaving a dry trough through the middle of the country. That single physical fact explains where most Kenyans live, how crops are grown, and why the map of population density looks like a bright, broken spine.</p><h2>The railway came before the capital</h2><p>In 1896, British engineers began laying the Uganda Railway from the port of Mombasa toward Lake Victoria. Halfway along the line, at a cold, swampy stop called Nyrobi, they built a depot and a station. Nairobi had no strategic importance and no long history as a settlement; it existed because the railway needed water and a place to repair locomotives. Within a decade it was the colony’s capital.</p><p>That origin story still shapes the country. The railway corridor concentrates trade, industry and administration in a narrow belt running from Mombasa through Nairobi to Kisumu. The rest of the country — the arid north, the pastoral rangelands of the east, the sparsely populated coast — was governed for much of the colonial period as a separate problem.</p><h2>The highlands hold the people</h2><p>The fertile volcanic soils and reliable rainfall of the central highlands attracted dense settlement and, later, the most contested land claims of the colonial era. Today, the old Central and Rift Valley provinces contain a disproportionate share of Kenya’s population and agricultural output. The dry lands cover most of the map but hold a small minority of its people.</p><p>That mismatch between land area and political weight is the quiet engine of Kenyan politics: constituency boundaries, revenue allocation, and debates over devolution all turn on where people live and who is counted.</p><h2>Why this matters now</h2><p>When Kenya adopted a new constitution in 2010, it created 47 counties and sent a share of national revenue to them. Devolution was designed partly to correct the concentration of power in Nairobi and the highlands. Whether it has worked depends on where you stand — but the map explains why the argument exists.</p>',
 1122, '2026-11-21', NULL, 'youtube', 'assets/img/episodes/kenya.svg', 0, 'published',
 NULL, 'Presenter: Wanjiku Kamau. Director: Jonas Lindqvist. Research: Fatima Diallo. Maps: The Big Picture Cartography Desk. Editor: Priya Raman.',
 'Why Kenya Looks Like This | Geography, Railways and Power | The Big Picture', 'How the Great Rift Valley, the Uganda Railway and the fertile highlands shaped Kenya’s borders, population and politics.'),
(12, 7, 12, 'South Sudan: Independent, But at Peace?', 'south-sudan-independent-but-at-peace',
 'The world’s youngest country became a nation in 2011. Fifteen years later, the question is not whether it is sovereign — but whether its people can live in peace.',
 'South Sudan holds Africa’s third-largest oil reserves, the Nile’s greatest swamp, and one of the most youthful populations on Earth. It also carries the scars of civil war. This film follows the long road from independence to a fragile, postponed peace — and asks what a durable settlement would actually require.',
 '<p>On 9 July 2011, South Sudan became the world’s newest country. The morning was full of ceremony: foreign dignitaries in Juba, a new flag raised over a new state, and queues of people who had voted for independence months earlier. The vote was almost unanimous. The promise was enormous.</p><h2>A country born from a long war</h2><p>Independence was the end of a 22-year insurgency against Khartoum, but it was not the beginning of South Sudanese politics. The Sudan People’s Liberation Movement (SPLM) had fought as a liberation army and then had to become a government — with almost no institutions, a cash economy built on oil, and a coalition held together by the memory of a common enemy.</p><p>When that enemy became a neighbour rather than a ruler, the coalition frayed. In December 2013, fighting broke out in Juba between units of the presidential guard and spread within days to Jonglei, Unity and Upper Nile states. What followed was a civil war that killed hundreds of thousands of people and displaced millions.</p><h2>The peace that keeps being extended</h2><p>The 2015 Agreement on the Resolution of the Conflict in South Sudan, and the 2018 Revitalised Agreement, created power-sharing arrangements and a timetable for elections, a permanent constitution and security-sector reform. Almost every deadline has slipped. In 2024 and 2025, transitional periods were extended again, pushing national elections to December 2026.</p><p>The delays are not only technical. Elections require a census, a voter roll, agreed boundaries and a unified army — none of which are fully in place. They also require trust between leaders who have fought each other and who still command armed factions.</p><h2>Oil, the Nile and leverage</h2><p>South Sudan’s economy runs on crude oil, exported through a pipeline across Sudan to the Red Sea. When Sudan’s own war disrupted that pipeline in 2024, government revenue collapsed and the currency came under severe pressure. The lesson is uncomfortable: the country’s fiscal survival depends on a neighbour’s war and a single export route.</p><p>Beyond oil, South Sudan sits on the Sudd, one of the world’s largest wetlands, and holds a share of the Nile’s waters. Its rivers and aquifers are a long-term source of diplomatic leverage — and of vulnerability, as climate shocks intensify seasonal flooding.</p><h2>What peace would actually take</h2><p>South Sudanese civil society groups, church leaders and independent analysts make a consistent argument: peace is not a signature on a power-sharing deal. It requires a credible army, an accountable budget, a justice process that addresses atrocities, and an election that people believe was real. Each of those is a multi-year project.</p><p>The country is not without assets. It has a young population, fertile riverine land, oil, water and a diaspora that has built networks across the world. Whether those assets become a foundation for stability or another generation of contest depends on choices that are being made now — in Juba, in the region, and in the capitals that fund the process.</p>',
 1458, '2026-12-12', NULL, 'youtube', 'assets/img/episodes/south-sudan.svg', 1, 'published',
 'No synthetic presenters, voices or fabricated archival footage are used in this film. AI tools assisted with transcription and subtitle timing. All research, interviews, maps, scripts and final edits were produced and verified by our editorial team.',
 'Presenter: Daniel Okafor. Director: Jonas Lindqvist. Research: Fatima Diallo and Hannah Adeyemi. Field producer: Atong Deng. Maps: The Big Picture Cartography Desk. Data: World Bank, IMF, UNMISS, UN OCHA. Editor: Priya Raman. Executive producer: Maya Patel.',
 'South Sudan: Independent, But at Peace? | The Big Picture Documentary', 'Fifteen years after independence, South Sudan has oil, water and a young population — and a peace process that keeps slipping. Watch the documentary.');

-- ------------------------------------------------------------
-- Chapters
-- ------------------------------------------------------------
INSERT INTO episode_chapters (episode_id, title, start_seconds, summary, sort_order) VALUES
(12, 'A country born with a promise', 0, '9 July 2011: the world’s newest nation and the expectations that came with it.', 1),
(12, 'The longest war', 132, 'How the SPLM’s liberation struggle shaped — and strained — the new state.', 2),
(12, 'The peace that never fully arrived', 340, 'December 2013, civil war, and the agreements that followed.', 3),
(12, 'Oil, pipelines and leverage', 565, 'Why one export route makes South Sudan’s budget hostage to its neighbour.', 4),
(12, 'What citizens say', 790, 'Voices from Juba, Bentiu and the diaspora on safety, services and trust.', 5),
(12, 'What peace would actually take', 1110, 'Army unification, elections, justice and the economics of stability.', 6),
(12, 'Sources and credits', 1325, 'The evidence behind the film and the team who made it.', 7),
(11, 'A rift through the middle', 0, 'How the East African Rift shaped Kenya’s highlands and dry lowlands.', 1),
(11, 'The railway came before the capital', 210, 'Mombasa to Lake Victoria, and the depot that became Nairobi.', 2),
(11, 'The highlands hold the people', 520, 'Why population and power cluster where the rain falls.', 3),
(11, 'The coast and the dry north', 760, 'Two regions with different economies and different bargains with the state.', 4),
(11, 'Devolution and the map of power', 930, 'What 47 counties changed — and what they did not.', 5),
(9, 'The river’s two sources', 0, 'Lake Victoria and the Ethiopian highlands: the twin origins of the Nile.', 1),
(9, 'Treaties written before independence', 240, 'How colonial-era water agreements still shape the dispute.', 2),
(9, 'The dam on the Blue Nile', 480, 'What the Grand Ethiopian Renaissance Dam changes downstream.', 3),
(9, 'Water security for eleven countries', 740, 'The arithmetic of population, agriculture and hydropower.', 4);

-- ------------------------------------------------------------
-- Sources & further reading
-- ------------------------------------------------------------
INSERT INTO episode_sources (episode_id, title, publisher, url, sort_order) VALUES
(12, 'UNMISS — United Nations Mission in South Sudan', 'United Nations', 'https://unmiss.unmissions.org/', 1),
(12, 'South Sudan Overview: Development news, research, data', 'World Bank', 'https://www.worldbank.org/en/country/southsudan', 2),
(12, 'South Sudan and the IMF', 'International Monetary Fund', 'https://www.imf.org/en/Countries/SSD', 3),
(12, 'South Sudan country profile', 'CIA World Factbook', 'https://www.cia.gov/the-world-factbook/countries/south-sudan/', 4),
(12, 'South Sudan humanitarian response', 'UN OCHA / ReliefWeb', 'https://reliefweb.int/country/ssd', 5),
(12, 'Revitalised Agreement on the Resolution of the Conflict in South Sudan (R-ARCSS)', 'IGAD / Peacemaker', 'https://peacemaker.un.org/', 6),
(11, 'Kenya Overview: Development news, research, data', 'World Bank', 'https://www.worldbank.org/en/country/kenya', 1),
(11, 'Kenya National Bureau of Statistics', 'KNBS', 'https://www.knbs.or.ke/', 2),
(11, 'Kenya — Country Profile', 'BBC News', 'https://www.bbc.com/news/world/africa/10782208', 3),
(11, 'Kenya: Facts and figures', 'United Nations Environment Programme', 'https://www.unep.org/regions/africa', 4),
(11, 'The Uganda Railway and the making of Nairobi', 'Kenya Railway Corporation', 'https://www.krc.co.ke/', 5),
(9, 'The Nile Basin Initiative', 'NBI', 'https://www.nilebasin.org/', 1),
(9, 'Cooperative Framework Agreement on the Nile', 'African Union / NBI', 'https://www.nilebasin.org/', 2),
(9, 'Grand Ethiopian Renaissance Dam: project overview', 'Ethiopian Electric Power', 'https://www.eep.gov.et/', 3),
(9, 'Nile water resources and transboundary cooperation', 'UNESCO', 'https://www.unesco.org/en/water', 4),
(10, 'Time zones and daylight saving: history and current rules', 'timeanddate.com', 'https://www.timeanddate.com/time/', 1),
(10, 'Standard time and the 1884 International Meridian Conference', 'Royal Museums Greenwich', 'https://www.rmg.co.uk/stories/topics/meridian-line', 2),
(10, 'Africa: time zones and regional integration', 'African Union', 'https://au.int/', 3),
(4, 'Small Island Developing States (SIDS)', 'United Nations', 'https://www.un.org/ohrlls/content/small-island-developing-states', 1),
(4, 'UNCLOS: United Nations Convention on the Law of the Sea', 'United Nations', 'https://www.un.org/depts/los/convention_agreements/convention_overview_convention.htm', 2),
(4, 'Rising sea levels and maritime boundaries', 'International Law Association', 'https://www.ila-hq.org/', 3),
(7, 'Antarctica: The World’s Largest Desert', 'NASA Earth Observatory', 'https://earthobservatory.nasa.gov/', 1),
(7, 'World Atlas of Desertification', 'European Commission Joint Research Centre', 'https://wad.jrc.ec.europa.eu/', 2),
(7, 'Climate classification and aridity indices', 'NOAA', 'https://www.noaa.gov/', 3),
(6, 'World Oil Chokepoints', 'U.S. Energy Information Administration', 'https://www.eia.gov/international/analysis/special-topics/World_Oil_Chokepoints', 1),
(6, 'UNCTAD Review of Maritime Transport', 'UNCTAD', 'https://unctad.org/topic/transport-and-trade-logistics/review-of-maritime-transport', 2),
(6, 'Strait of Hormuz: energy transit and risk', 'International Energy Agency', 'https://www.iea.org/', 3),
(5, 'The Berlin Conference and the partition of Africa', 'Encyclopaedia Britannica', 'https://www.britannica.com/event/Berlin-Conference', 1),
(5, 'General Act of the Berlin Conference (1885)', 'Internet Modern History Sourcebook', 'https://sourcebooks.fordham.edu/mod/1884berlin.asp', 2),
(5, 'African boundaries: colonial legacies and contemporary politics', 'African Union Border Programme', 'https://au.int/en/aubp', 3),
(8, 'Capital cities: planning and politics', 'Encyclopaedia Britannica', 'https://www.britannica.com/topic/capital-city', 1),
(8, 'Kazakhstan’s capital relocation', 'Government of Kazakhstan', 'https://www.gov.kz/', 2),
(8, 'Canberra: the compromise capital', 'National Capital Authority', 'https://www.nca.gov.au/', 3),
(1, 'Cyprus: the Green Line and the buffer zone', 'United Nations Peacekeeping', 'https://peacekeeping.un.org/en/mission/unficyp', 1),
(1, 'Nicosia: a divided capital', 'Encyclopaedia Britannica', 'https://www.britannica.com/place/Nicosia', 2),
(2, 'Tonle Sap Lake and the Mekong flood pulse', 'Mekong River Commission', 'https://www.mrcmekong.org/', 1),
(2, 'Cambodia: wetlands and fisheries', 'FAO', 'https://www.fao.org/cambodia/en/', 2),
(2, 'Hydropower and sediment change in the Mekong', 'Mekong Dam Observatory', 'https://www.mekongdamobservatory.org/', 3),
(3, 'Arctic Council', 'Arctic Council Secretariat', 'https://arctic-council.org/', 1),
(3, 'Arctic Ocean and Law of the Sea', 'NOAA Arctic Program', 'https://www.pmel.noaa.gov/arctic/', 2),
(3, 'Arctic sea ice minimum', 'NASA Climate', 'https://climate.nasa.gov/vital-signs/sea-ice/', 3);

-- ------------------------------------------------------------
-- Article categories
-- ------------------------------------------------------------
INSERT INTO article_categories (id, name, slug, description, display_order) VALUES
(1, 'Country Explainers', 'country-explainers', 'One country, decoded: geography, history, power and the forces shaping its present.', 1),
(2, 'Historical Timelines', 'historical-timelines', 'Turning points in order, with the context that makes them make sense.', 2),
(3, 'Maps & Data Stories', 'maps-data-stories', 'Original maps and visual evidence that make global patterns visible.', 3),
(4, 'Glossary', 'glossary', 'The terms behind the headlines, defined clearly and without jargon.', 4),
(5, 'How Does This Work?', 'how-does-it-work', 'Plain-language explanations of the systems that shape everyday life.', 5);

-- ------------------------------------------------------------
-- Articles / explainers
-- ------------------------------------------------------------
INSERT INTO articles (id, article_category_id, author_name, title, slug, excerpt, content, reading_minutes, featured_image, publish_date, status, is_featured, seo_title, seo_description) VALUES
(1, 1, 'The Big Picture Editorial Desk', 'South Sudan Explained: The World’s Youngest Country at a Crossroads', 'south-sudan-explained',
 'Oil, the Nile and a peace process that keeps slipping: a clear guide to the forces shaping South Sudan fifteen years after independence.',
 '<p>South Sudan became independent on 9 July 2011 after a referendum that was almost unanimous. It inherited a long civil war’s scars, a vast territory, and some of the most valuable natural assets in Africa. Fifteen years later, it is still trying to turn sovereignty into stability.</p><h2>The basics</h2><p>South Sudan is landlocked and bordered by Sudan, Ethiopia, Kenya, Uganda, the Democratic Republic of the Congo and the Central African Republic. Its capital is Juba, a river city on the White Nile. The country is home to more than 60 ethnic groups and dozens of languages; English is the official working language, with Juba Arabic widely spoken.</p><h2>Why oil matters so much</h2><p>South Sudan holds substantial oil reserves, but it has no refinery and no coastline. Crude travels by pipeline through Sudan to the Red Sea. When Sudan’s civil war disrupted that infrastructure in 2024, South Sudan’s oil exports and government revenue fell sharply. A country that depends on one export route for most of its foreign currency has very little room to absorb shocks.</p><h2>Water and the Sudd</h2><p>The White Nile passes through the Sudd, one of the largest wetlands on Earth. The swamp supports fisheries, grazing and wildlife, and it matters far beyond South Sudan’s borders because it is part of the Nile system that eleven countries share. Water is therefore both a domestic livelihood issue and a diplomatic one.</p><h2>The peace process</h2><p>The 2018 Revitalised Agreement created a transitional government and set a timetable for elections, a permanent constitution and a unified army. Those deadlines have repeatedly been extended. A credible national election requires a census, a voter register, agreed constituency boundaries and a security environment in which people can campaign safely. None is fully in place.</p><h2>What to watch</h2><ul><li><strong>Elections:</strong> whether the December 2026 date holds, and whether the process is inclusive.</li><li><strong>Oil revenue:</strong> whether the pipeline through Sudan returns to full capacity.</li><li><strong>Flooding:</strong> seasonal floods have displaced hundreds of thousands of people in recent years.</li><li><strong>Justice:</strong> whether a credible transitional justice process is established.</li></ul><p>Our documentary <a href="/documentary/south-sudan-independent-but-at-peace">South Sudan: Independent, But at Peace?</a> follows these threads in depth.</p>',
 6, 'assets/img/articles/south-sudan-explained.svg', '2026-12-10', 'published', 1,
 'South Sudan Explained: Oil, the Nile and the Peace Process | The Big Picture',
 'A clear guide to South Sudan: oil pipelines, the Sudd wetlands, the 2018 peace agreement, postponed elections and what to watch next.'),
(2, 1, 'Wanjiku Kamau', 'Kenya Explained: How Geography Built a Nation', 'kenya-explained',
 'The Rift Valley, the railway and the highlands explain more about Kenya’s politics than any speech. Here is how to read the map.',
 '<p>Kenya’s borders were drawn by British administrators, but the country’s internal shape was made by geology. The East African Rift runs north to south through the country, creating a highland belt on either side of a dry valley floor. Most Kenyans live in the wet, fertile highlands; most of the land area is arid or semi-arid.</p><h2>The railway and the capital</h2><p>The Uganda Railway, begun from Mombasa in 1896, reached a swampy depot halfway to Lake Victoria called Nyrobi in 1899. Nairobi grew from that depot into the colony’s capital and later the capital of independent Kenya. The railway corridor still concentrates manufacturing, logistics and administration.</p><h2>The colonial land question</h2><p>The best highland land was alienated for European settlement, pushing African farmers onto smaller reserves and creating grievances that shaped the Mau Mau uprising in the 1950s. Independence in 1963 returned political power, but land inequality and disputes over ancestral claims have never fully gone away.</p><h2>Devolution since 2010</h2><p>The 2010 constitution created 47 counties and required at least 15 percent of national revenue to be shared among them. Devolution has moved money and clinics closer to people, but it has also created new contests over governorships, ward boundaries and county budgets.</p><h2>Kenya today</h2><p>Kenya is East Africa’s largest economy and a hub for technology, logistics and diplomacy. It is also a young country: roughly three-quarters of the population is under 35. Jobs, land, food prices and the cost of living are the issues that mobilise voters.</p><p>Watch <a href="/documentary/why-kenya-looks-like-this">Why Kenya Looks Like This</a> for the visual version of this story.</p>',
 5, 'assets/img/articles/kenya-explained.svg', '2026-11-18', 'published', 1,
 'Kenya Explained: Geography, the Railway and Devolution | The Big Picture',
 'How the Great Rift Valley, the Uganda Railway and the highlands shaped Kenya’s population, economy and politics, explained clearly.'),
(3, 1, 'Tomás Ferreira', 'Chile Explained: A Long, Thin Country', 'chile-explained',
 'Chile stretches 4,300 kilometres from the Atacama to Patagonia. Its geography explains its economy, its earthquakes and its constitutional debates.',
 '<p>Chile is one of the longest countries in the world relative to its width: about 4,300 kilometres from north to south, and rarely more than 180 kilometres from the Andes to the Pacific. That shape is not a curiosity. It is the key to understanding the country.</p><h2>Three zones</h2><p>The north is the Atacama, one of the driest deserts on Earth. It holds the world’s largest copper reserves and huge lithium deposits. The centre, around Santiago and the Central Valley, is Mediterranean in climate and holds most of the population and agriculture. The south is a landscape of lakes, volcanoes and fjords, with a cooler, wetter climate and a smaller population.</p><h2>Copper and the export economy</h2><p>Copper accounts for roughly half of Chile’s exports. The state copper company, Codelco, is one of the world’s largest producers. That mineral wealth funds public spending, but it also exposes the budget to swings in global commodity prices — a pattern economists call “copper dependence”. Lithium, used in batteries, has become a second strategic resource.</p><h2>Living with earthquakes</h2><p>Chile sits on the Pacific “Ring of Fire”, where the Nazca Plate slides beneath the South American Plate. The 1960 Valdivia earthquake was the most powerful ever recorded. Building codes and emergency planning have improved dramatically, but the risk is permanent.</p><h2>The constitutional question</h2><p>In 2019, mass protests over inequality and the cost of living led to a national agreement to rewrite the constitution inherited from the Pinochet era. Two draft constitutions were rejected in referendums, in 2022 and 2023, leaving the 1980 text in place with reforms. The debate is really about how to distribute the gains of a resource economy.</p>',
 5, 'assets/img/articles/chile-explained.svg', '2026-10-30', 'published', 0,
 'Chile Explained: Geography, Copper and the Constitution | The Big Picture',
 'Why Chile is so long and thin, how copper and lithium shape its economy, and what the constitutional debate is really about.'),
(4, 1, 'The Big Picture Editorial Desk', 'Singapore Explained: How a Small Island Became a Global Hub', 'singapore-explained',
 'No resources, no hinterland, few options. Singapore’s rise is a story about location, institutions and relentless infrastructure.',
 '<p>Singapore is a city-state of about six million people on an island at the southern tip of the Malay Peninsula. It has no oil, no minerals and almost no farmland. On paper, it should be a modest trading port. Instead, it is one of the world’s wealthiest countries and a hub for shipping, finance, refining and semiconductors.</p><h2>Location, twice over</h2><p>Singapore sits at the entrance to the Strait of Malacca, the shortest sea route between the Indian Ocean and East Asia. Almost a third of global traded goods pass through or near the strait. The island’s location made it a natural entrepôt in the colonial era; the Port of Singapore is now one of the busiest container ports in the world.</p><h2>Institutions and the long view</h2><p>After independence in 1965, the government of Lee Kuan Yew built an unusual model: a strong state that planned land use, invested in public housing, attracted foreign multinationals and kept fiscal reserves through Temasek and GIC. The Housing and Development Board now houses roughly 80 percent of residents. The airport, port and research institutes were built decades ahead of demand.</p><h2>The limits of the model</h2><p>Singapore’s success comes with questions. It is highly dependent on trade, so a global slowdown hits quickly. Inequality has widened, and the cost of housing and cars is among the highest in the world. It also faces a climate risk familiar to low-lying island states: sea-level rise.</p><h2>The lesson</h2><p>Singapore is often held up as proof that geography is destiny. The more accurate lesson is that geography sets the opportunities, while institutions decide whether a country can use them.</p>',
 4, 'assets/img/articles/singapore-explained.svg', '2026-10-16', 'published', 0,
 'Singapore Explained: Location, Institutions and Trade | The Big Picture',
 'How Singapore turned a strategic island with no resources into a global hub for shipping, finance and technology — and the risks it faces.'),
(5, 2, 'Fatima Diallo', 'A Short Timeline of the Nile: From Pharaohs to Grand Dam', 'timeline-nile',
 'Five thousand years of water politics, in one timeline: ancient irrigation, colonial treaties, independence, and the dam that changed the argument.',
 '<p>The Nile is usually called the world’s longest river. Its watershed covers eleven countries and supports more than 250 million people. The story of who controls its water is almost as old as recorded history.</p><h2>Ancient Egypt: managing the flood</h2><p>Ancient Egyptian agriculture depended on the annual flood, which deposited fertile silt along the valley. Basin irrigation and, later, lifting devices such as the shaduf allowed farmers to capture the floodwaters. The Nile’s predictability was the foundation of the state.</p><h2>1899–1959: the colonial and Cold War treaties</h2><p>The 1899 and 1902 agreements between Britain and Egypt (then controlling Sudan) allocated water largely to Egypt. The 1929 Nile Waters Agreement gave Egypt a veto over upstream projects. In 1959, after Sudanese independence, Egypt and Sudan signed a new agreement dividing the entire average flow between them — 55.5 billion cubic metres for Egypt and 18.5 billion for Sudan — without consulting the other riparians.</p><h2>1999: the Nile Basin Initiative</h2><p>Ten riparian states created the Nile Basin Initiative to promote cooperative planning. In 2010, several upstream countries signed the Cooperative Framework Agreement, which asserts that no state’s use of the river should cause significant harm to others. Egypt and Sudan did not sign.</p><h2>2011–today: the Grand Ethiopian Renaissance Dam</h2><p>Ethiopia began construction of the Grand Ethiopian Renaissance Dam (GERD) on the Blue Nile in 2011. The dam is designed to generate about 5,150 megawatts and to turn Ethiopia into a power exporter. Egypt fears reduced downstream flow, especially during droughts. Sudan sits between the two, benefiting from flood control and electricity while worrying about dam safety and water timing.</p><h2>Where things stand</h2><p>Negotiations over filling and operating rules have stalled repeatedly. Ethiopia has continued filling the reservoir during wet seasons. The dispute is less about the dam’s existence than about how fast it fills and who coordinates releases during droughts — a technical question with enormous political weight.</p><p>Explore the hydrological background in our film <a href="/documentary/the-real-reason-the-nile-matters">The Real Reason the Nile Matters</a>.</p>',
 6, 'assets/img/articles/timeline-nile.svg', '2026-10-22', 'published', 1,
 'Nile River Timeline: Treaties, Dams and Water Politics | The Big Picture',
 'A clear timeline of the Nile: ancient irrigation, the 1929 and 1959 treaties, the Nile Basin Initiative and the Grand Ethiopian Renaissance Dam dispute.'),
(6, 2, 'Kwame Mensah', 'Berlin 1884: How Africa’s Borders Were Drawn', 'berlin-conference-1884',
 'The Berlin Conference is blamed for everything from straight-line borders to modern conflict. Here is what it actually did — and what it did not.',
 '<p>Between November 1884 and February 1885, representatives of fourteen European states and the United States met in Berlin at the invitation of Chancellor Otto von Bismarck. No African rulers were present. The meeting is often described as the moment Europe “carved up” Africa. The reality is more specific.</p><h2>What the conference actually decided</h2><p>The Berlin Conference did not draw a complete map of Africa. Its main achievement was the principle of “effective occupation”: a European power could claim territory only if it actually administered it and notified the other signatories. It also declared free trade in the Congo basin and internationalised navigation on the Congo and Niger rivers. The scramble for territory accelerated as a result.</p><h2>How the lines were drawn</h2><p>Most colonial boundaries were fixed later, through bilateral treaties between European powers, often based on incomplete maps and little knowledge of local politics. Some lines followed rivers or trade routes; others were straight lines drawn with a ruler through desert. Roughly 30 percent of African borders today are straight lines.</p><h2>What the borders cut through</h2><p>Colonial boundaries divided communities that had lived under the same kingdoms or kinship networks, and joined others that had little in common. They also created landlocked territories and narrow corridors whose viability depended on ports controlled by neighbours. Those choices shape trade, security and identity today.</p><h2>Continuity after independence</h2><p>In 1964, the Organisation of African Unity agreed to respect colonial borders as they stood, to avoid a cascade of secessionist wars. The African Union has maintained that principle, with limited exceptions. The lines drawn in the nineteenth century are therefore still the legal framework of the twenty-first.</p>',
 5, 'assets/img/articles/berlin-conference-1884.svg', '2026-08-25', 'published', 0,
 'Berlin Conference 1884: What Really Happened | The Big Picture',
 'What the Berlin Conference did and did not decide, how colonial borders were actually drawn, and why those lines still define modern Africa.'),
(7, 2, 'The Big Picture Editorial Desk', 'The Suez Canal: 150 Years of Chokepoint Politics', 'suez-canal-timeline',
 'Opened in 1869, nationalised in 1956, blocked in 2021. The Suez Canal is a shortcut that keeps rewriting the rules of global trade.',
 '<p>The Suez Canal connects the Mediterranean Sea to the Red Sea, allowing ships to travel between Europe and Asia without going around Africa. It saves roughly 7,000 kilometres on a typical Europe–Asia voyage. That shortcut gives the canal enormous strategic and economic value.</p><h2>1869: a French engineering triumph</h2><p>Built by the Suez Canal Company under Ferdinand de Lesseps, the canal opened in November 1869. It was financed largely by French shareholders, with the Egyptian government holding a substantial stake. Britain initially opposed the project, then bought Egypt’s shares in 1875.</p><h2>1956: nationalisation and the Suez Crisis</h2><p>After Britain withdrew its offer to fund the Aswan High Dam, Egyptian President Gamal Abdel Nasser nationalised the canal in July 1956. Britain, France and Israel invaded Egypt in response. Under pressure from the United States and the Soviet Union, they withdrew, and the canal reopened in 1957 under Egyptian control. The crisis marked the end of Britain’s role as a primary power in the region.</p><h2>1967–1975: the eight-year closure</h2><p>The canal was closed during the Arab–Israeli wars after the Six-Day War in 1967. Fifteen ships were trapped in the Great Bitter Lake for eight years. Egypt reopened the canal in 1975 after clearing mines and debris.</p><h2>2015 and 2021</h2><p>Egypt opened a parallel channel in 2015 to increase capacity and reduce waiting times. In March 2021, the container ship Ever Given ran aground across the canal and blocked it for six days, holding up an estimated $9 billion of trade per day. In 2023–24, attacks on shipping in the Red Sea pushed many vessels to avoid the canal and reroute around the Cape of Good Hope, cutting canal revenue sharply.</p><h2>Why it matters</h2><p>Chokepoints concentrate risk. A single blockage, attack or drought can raise freight rates and delivery times across the world. The Suez Canal is a reminder that globalisation runs through very narrow passages.</p>',
 5, 'assets/img/articles/suez-canal-timeline.svg', '2026-09-05', 'published', 0,
 'Suez Canal History: 1869 to Today | The Big Picture',
 'From 1869 to the Ever Given and Red Sea disruption: how the Suez Canal became a vital, vulnerable chokepoint in world trade.'),
(8, 3, 'The Big Picture Data Studio', 'Five Maps That Explain Why Africa Has So Many Time Zones', 'africa-time-zones-map',
 'Africa stretches across four hours of solar time — and five or six time zones depending on how you count. These maps show why.',
 '<p>Africa is the only continent crossed by both the Prime Meridian and the Equator. It spans roughly 7,400 kilometres from west to east, from Cape Verde in the Atlantic to Somalia’s Horn. That is wide enough to cover four hours of solar time. Yet the continent uses more time zones than that because standard time was imposed for administrative convenience, not to match the sun.</p><h2>Map 1: The solar reality</h2><p>Solar noon moves west across the continent every hour. Dakar, at 17°W, is nearly an hour and a half behind Cairo in solar time. Under a purely solar system, Africa would use four to five zones: roughly UTC−1, UTC, UTC+1, UTC+2 and UTC+3.</p><h2>Map 2: The colonial grid</h2><p>At the 1884 International Meridian Conference in Washington, the world agreed to a single prime meridian at Greenwich. European colonial administrations then applied metropolitan time to their territories. British East Africa kept UTC+2:30 for decades; Southern Rhodesia used UTC+2:10. These offsets were administrative, not astronomical.</p><h2>Map 3: The modern patchwork</h2><p>Today Africa uses UTC−1 (Cape Verde), UTC (Ghana, Ivory Coast, Mali, Senegal and others), UTC+1 (Nigeria, Cameroon, DR Congo’s west, Angola), UTC+2 (Egypt, Sudan, South Africa, Rwanda), UTC+3 (Kenya, Ethiopia, Tanzania, Somalia) and UTC+4 (Mauritius, Seychelles). That is six offsets across the mainland and nearby islands.</p><h2>Map 4: The odd ones out</h2><p>Morocco stays on UTC+1 permanently, except during Ramadan, when it moves to UTC. Namibia uses UTC+2. Lesotho, Eswatini and South Africa share a single zone despite spanning more than 1,000 kilometres. The boundaries between zones rarely follow natural features.</p><h2>Map 5: The integration question</h2><p>The African Union has discussed harmonising time zones to ease trade and transport, but no continent-wide change has been adopted. The debate mirrors a wider question: should clocks follow the sun, or should they follow the market?</p>',
 5, 'assets/img/articles/africa-time-zones-map.svg', '2026-11-04', 'published', 1,
 'Africa Time Zones Map: Why the Continent Has So Many | The Big Picture',
 'Five original maps explain Africa’s six time zones, the 1884 prime meridian decision and why clocks rarely match the sun.'),
(9, 3, 'The Big Picture Data Studio', 'The World’s Oil Chokepoints, Mapped', 'oil-chokepoints-map',
 'Four narrow waterways carry a huge share of global energy. These maps show where the oil goes, and where it can get stuck.',
 '<p>Most of the world’s oil does not travel directly from well to refinery. It moves by tanker through a small number of narrow straits. When one of those passages is disrupted, the effects ripple through freight rates, insurance premiums and eventually pump prices.</p><h2>1. The Strait of Hormuz</h2><p>Between Iran and Oman, Hormuz connects the Persian Gulf to the Gulf of Oman. At its narrowest, the shipping lanes are only a few kilometres wide. Roughly 20 million barrels per day — about one-fifth of global petroleum liquids consumption — pass through it, mostly from Saudi Arabia, Iraq, Kuwait, the UAE and Qatar. There is no comparable sea alternative; pipelines can bypass only a fraction of the volume.</p><h2>2. The Strait of Malacca</h2><p>Between the Malay Peninsula and Sumatra, Malacca is the shortest route between the Indian Ocean and East Asia. It carries around a quarter of the world’s traded goods and a large share of crude oil bound for China, Japan and South Korea. Its narrowest point, the Phillips Channel, is less than three kilometres wide.</p><h2>3. The Suez Canal and SUMED pipeline</h2><p>Suez links the Mediterranean and the Red Sea. It handles roughly 10 percent of global seaborne trade, including a significant share of oil and liquefied natural gas moving from the Gulf to Europe. The SUMED pipeline carries crude from Ain Sukhna on the Red Sea to Sidi Kerir on the Mediterranean, offering a partial bypass.</p><h2>4. The Bab el-Mandeb Strait</h2><p>Between Yemen and Djibouti and Eritrea, Bab el-Mandeb is the southern gateway to the Red Sea and Suez. Attacks on shipping from Yemen since late 2023 have pushed many operators to avoid the route entirely. The alternative, around the Cape of Good Hope, adds roughly ten days to an Asia–Europe voyage.</p><h2>5. The Danish Straits and the Turkish Straits</h2><p>Smaller in volume but still strategic, the Danish Straits carry Russian oil exports from the Baltic, while the Bosphorus and Dardanelles control access between the Black Sea and the Mediterranean. Turkey restricts the transit of large tankers and warships under the Montreux Convention.</p><h2>What the map tells us</h2><p>Energy security is not only about reserves. It is about routes. Diversification — of suppliers, of routes and of energy sources — is expensive, which is why chokepoints remain both economic bottlenecks and political leverage.</p>',
 6, 'assets/img/articles/oil-chokepoints-map.svg', '2026-09-10', 'published', 0,
 'World Oil Chokepoints Mapped: Hormuz, Malacca, Suez, Bab el-Mandeb | The Big Picture',
 'Where the world’s most important oil chokepoints are, how much energy passes through them, and what disruption would mean.'),
(10, 3, 'The Big Picture Data Studio', 'Where the World’s Fresh Water Actually Is', 'global-freshwater-map',
 'Only a tiny fraction of Earth’s water is fresh and liquid. These maps show where it sits — and why so many people live nowhere near it.',
 '<p>Water covers about 71 percent of Earth’s surface, but 97 percent of it is salty. Of the remaining 3 percent, most is locked in glaciers and ice sheets. Less than 1 percent of all water on Earth is fresh, liquid and accessible in lakes, rivers, groundwater and soil.</p><h2>Map 1: Fresh water by region</h2><p>Fresh water is wildly unevenly distributed. Brazil alone holds roughly 12 percent of the world’s renewable fresh water; Canada and Russia hold large shares in lakes and rivers; China, India and the United States have significant totals but also huge populations. Nine countries hold roughly 60 percent of the world’s accessible fresh water.</p><h2>Map 2: Renewable supply per person</h2><p>When water is divided by population, the picture flips. The Middle East and North Africa have the lowest renewable water availability per person on Earth. Kuwait, Bahrain, Qatar and Jordan are among the most water-scarce countries. Parts of sub-Saharan Africa face “economic water scarcity” — enough rain, but not enough storage, treatment and distribution.</p><h2>Map 3: Groundwater</h2><p>Groundwater supplies drinking water for billions of people and about 40 percent of irrigation globally. NASA GRACE satellite data have shown significant depletion in the Arabian Peninsula, the Indus Basin, the North China Plain, California’s Central Valley and the Ganges–Brahmaputra basin. Aquifers can take decades or centuries to recharge.</p><h2>Map 4: Agriculture uses the most</h2><p>Globally, agriculture accounts for roughly 70 percent of freshwater withdrawals. In South Asia and parts of Africa it is higher. Industry and energy use about 19 percent, and municipalities about 11 percent. That is why water policy is mostly agricultural policy.</p><h2>Map 5: Shared basins</h2><p>More than 260 rivers and lake basins cross national borders. The Nile, Mekong, Danube, Jordan, Indus and Colorado are all shared. International water law exists, but enforcement is weak, which makes transboundary basins a recurring source of tension.</p><h2>The big picture</h2><p>The world is not running out of water. It is misallocating, polluting and exhausting the accessible fresh water it has — in a pattern that maps closely onto population and agriculture.</p>',
 5, 'assets/img/articles/global-freshwater-map.svg', '2026-09-18', 'published', 0,
 'Where Is the World’s Fresh Water? Maps and Data | The Big Picture',
 'Maps of global fresh water: how much is accessible, who has the least per person, groundwater depletion and shared river basins.'),
(11, 4, 'The Big Picture Editorial Desk', 'Glossary: What Is a Chokepoint?', 'glossary-chokepoint',
 'A chokepoint is a narrow passage on a trade route that is hard to bypass. Here is why a few straits and canals matter so much.',
 '<p><strong>Chokepoint</strong> (noun): a narrow geographic passage — usually a strait, canal or mountain corridor — through which a large volume of trade, energy or people must pass, and which is difficult or impossible to bypass.</p><h2>Why it matters</h2><p>Chokepoints concentrate risk. Blocking one can raise shipping costs, delay goods and push up prices far from the blockage itself. They also give the states that control them leverage. The Strait of Hormuz and the Strait of Malacca are the classic maritime examples; the Suez Canal is the best-known man-made one.</p><h2>What makes a passage a chokepoint?</h2><ul><li><strong>Volume:</strong> a large share of a strategic commodity or of global trade must pass through it.</li><li><strong>Limited alternatives:</strong> detours are much longer, expensive or unavailable.</li><li><strong>Political sensitivity:</strong> the passage is narrow enough to be threatened, or bordered by rival states.</li></ul><h2>Common misconception</h2><p>Chokepoints are not necessarily narrow. The Malacca Strait is 2.8 kilometres wide at its narrowest, while the Mozambique Channel is 400 kilometres wide. What unites them is not width but the lack of a practical alternative route.</p><h2>Related terms</h2><p><a href="/article/oil-chokepoints-map">Oil chokepoints</a> · <a href="/article/how-suez-canal-works">How the Suez Canal works</a> · <a href="/article/glossary-landlocked">Landlocked country</a></p>',
 3, 'assets/img/articles/glossary-chokepoint.svg', '2026-09-14', 'published', 0,
 'What Is a Chokepoint? Definition and Examples | The Big Picture',
 'A clear definition of a geographic chokepoint, why the Strait of Hormuz and Malacca matter, and what makes a passage strategically vital.'),
(12, 4, 'The Big Picture Editorial Desk', 'Glossary: What Is a Landlocked Country?', 'glossary-landlocked',
 'A landlocked country has no coastline. That simple fact carries deep consequences for trade, security and development.',
 '<p><strong>Landlocked country</strong> (noun): a sovereign state entirely surrounded by land, with no coastline of its own. There are currently 44 landlocked countries, including two doubly landlocked states: Uzbekistan and Liechtenstein.</p><h2>Why it matters</h2><p>Landlocked countries depend on neighbouring states to reach the sea. Their imports and exports must cross at least one foreign border by road, rail or pipeline, adding time, cost and political risk. UNCTAD estimates that transit costs can add 50 percent or more to the trade costs of landlocked developing countries.</p><h2>Examples in the news</h2><ul><li><strong>South Sudan</strong> exports its oil through a pipeline across Sudan to the Red Sea.</li><li><strong>Ethiopia</strong>, Africa’s second-most populous country, relies on the Port of Djibouti for most of its trade.</li><li><strong>Bolivia</strong> lost its coastline to Chile in the War of the Pacific (1879–1884) and maintains a maritime claim.</li><li><strong>Mongolia</strong> sits between Russia and China and depends on both for transit.</li><li><strong>Nepal and Bhutan</strong> trade through Indian ports.</li></ul><h2>Not just a handicap</h2><p>Landlocked states can turn transit dependence into regional integration. Switzerland, Austria and Luxembourg are landlocked and among the world’s richest economies. Geography raises the cost of trade, but institutions and infrastructure can lower it.</p><h2>Related terms</h2><p><a href="/article/glossary-chokepoint">Chokepoint</a> · <a href="/article/glossary-microstate">Microstate</a> · <a href="/article/south-sudan-explained">South Sudan explained</a></p>',
 3, 'assets/img/articles/glossary-landlocked.svg', '2026-09-21', 'published', 0,
 'What Is a Landlocked Country? Definition and Examples | The Big Picture',
 'What landlocked means, why the 44 landlocked countries face higher trade costs, and how states like South Sudan and Ethiopia cope.'),
(13, 4, 'The Big Picture Editorial Desk', 'Glossary: What Is a Microstate?', 'glossary-microstate',
 'From Vatican City to Tuvalu, microstates are tiny in area and population — but they are full sovereign actors in the international system.',
 '<p><strong>Microstate</strong> (noun): a sovereign state with a very small territory or population. There is no single agreed threshold, but the United Nations and most scholars count states with fewer than about one million people or a few hundred square kilometres as microstates.</p><h2>The usual list</h2><p>Europe has Andorra, Liechtenstein, Malta, Monaco, San Marino and Vatican City. The Pacific has Nauru, Palau, Tuvalu, Kiribati, the Marshall Islands and Micronesia. The Caribbean has Barbados, Saint Lucia, Grenada and others. Singapore and Bahrain are sometimes included on economic or population grounds, though both are far larger than classic microstates.</p><h2>How small states exercise power</h2><ul><li><strong>UN voting and diplomacy:</strong> each state has one vote in the UN General Assembly.</li><li><strong>Niche economies:</strong> offshore finance, tourism, shipping registries and citizenship-by-investment.</li><li><strong>Strategic location:</strong> islands sit astride sea lanes, cables and fishing grounds.</li><li><strong>Moral authority:</strong> Pacific island states have shaped global climate diplomacy far beyond their size.</li></ul><h2>The climate question</h2><p>Low-lying atoll states such as Tuvalu and Kiribati face existential risk from sea-level rise. International law is still working out what happens to a state’s membership, maritime zones and sovereignty if its territory becomes uninhabitable — which is why “statehood” is no longer only an academic question.</p><h2>Related terms</h2><p><a href="/article/glossary-landlocked">Landlocked country</a> · <a href="/documentary/why-islands-become-microstates">Why islands become microstates</a></p>',
 3, 'assets/img/articles/glossary-microstate.svg', '2026-11-12', 'published', 0,
 'What Is a Microstate? Definition and Examples | The Big Picture',
 'What counts as a microstate, which countries qualify, how tiny states exercise global influence, and why sea-level rise is a legal problem.'),
(14, 5, 'The Big Picture Editorial Desk', 'How Does a City Become a Capital?', 'how-a-city-becomes-a-capital',
 'Conquest, compromise, climate or careful planning: there are four main routes to becoming a capital city. Most capitals took more than one.',
 '<p>A capital is where a country’s government sits — but there is no universal rule for how it gets there. Most capitals became capitals in one of four ways.</p><h2>1. It was already the centre of power</h2><p>London, Paris, Tokyo, Cairo and Beijing were seats of government long before modern states existed. Their advantage is path dependence: institutions, courts, banks, embassies and transport networks accumulate around power and are hard to move. Roughly two-thirds of the world’s capitals were major cities before they became capitals.</p><h2>2. It was a compromise</h2><p>Some capitals were chosen because rivals could not agree on each other’s cities. Canberra was built between Sydney and Melbourne; Ottawa was selected between Toronto and Montreal; Washington, D.C. was a compromise between northern and southern states. Nigeria moved its capital from Lagos to Abuja in 1991 partly to place the government in a more neutral, centrally located territory.</p><h2>3. It was planned from scratch</h2><p>Brasília (1960), Islamabad (1960s), Chandigarh (1950s), Naypyidaw (2005) and Indonesia’s new capital Nusantara (under construction) were purpose-built. Planned capitals promise order, security and national symbolism — and often struggle to develop organic urban life.</p><h2>4. It was moved for politics or security</h2><p>Kazakhstan moved its capital from Almaty to Astana (now Nur-Sultan, then Astana again) in 1997 to be closer to the Russian-speaking north and to the centre of the country. Myanmar moved from Yangon to Naypyidaw in 2005. Tanzania moved from Dar es Salaam to Dodoma, though many ministries remain in Dar. Bolivia has a constitutional capital, Sucre, and a seat of government, La Paz.</p><h2>Why moving a capital is hard</h2><p>Capitals are sunk investments: ministries, embassies, courts, universities and the homes of officials. Moving them costs tens of billions and takes decades. That is why most countries keep the capital they have — even when they complain about it.</p><p>Watch <a href="/documentary/how-a-city-becomes-a-capital">How a City Becomes a Capital</a> for the map-led version.</p>',
 5, 'assets/img/articles/how-a-city-becomes-a-capital.svg', '2026-10-08', 'published', 1,
 'How Does a City Become a Capital? | The Big Picture',
 'Four routes to becoming a capital: historic seats of power, compromises like Canberra, planned cities like Brasília and political relocations.'),
(15, 5, 'The Big Picture Editorial Desk', 'How Does a Country Join the United Nations?', 'how-country-joins-un',
 'Recognition, a Security Council vote and a General Assembly majority. Here is the step-by-step path to a seat at the UN.',
 '<p>The United Nations began in 1945 with 51 member states. Today it has 193. Joining is a legal and political process, not simply a matter of declaring independence.</p><h2>Step 1: Statehood and recognition</h2><p>The UN Charter says membership is open to “peace-loving states” that accept the obligations of the Charter and are able, in the judgment of the organisation, to carry them out. In practice, a candidate needs to be a state under international law — defined by the 1933 Montevideo Convention as having a permanent population, a defined territory, a government and the capacity to enter relations with other states. Recognition by other countries matters politically but is not strictly a legal requirement.</p><h2>Step 2: Application to the Secretary-General</h2><p>The applicant sends a formal application to the UN Secretary-General, who forwards it to the Security Council. A letter of endorsement from two member states is traditionally included.</p><h2>Step 3: Security Council recommendation</h2><p>The Security Council considers the application. Under Article 4(2) of the Charter, it recommends admission to the General Assembly. In practice, the five permanent members — China, France, Russia, the United Kingdom and the United States — must not block the recommendation, because admission is treated as a substantive matter requiring nine affirmative votes without a veto.</p><h2>Step 4: General Assembly vote</h2><p>If the Security Council recommends admission, the General Assembly votes. Admission requires a two-thirds majority of members present and voting. The new state is admitted when the resolution is adopted.</p><h2>Why some states are not members</h2><ul><li><strong>Kosovo</strong> is recognised by more than 100 countries but has not been admitted because Russia and China are unlikely to support it in the Security Council.</li><li><strong>Taiwan</strong> is not a UN member; the UN recognises the People’s Republic of China as the sole legitimate representative of China.</li><li><strong>Palestine</strong> is a non-member observer state, a status granted by the General Assembly in 2012.</li><li><strong>The Holy See</strong> and the State of Palestine are the two non-member observer states.</li></ul><h2>Observer status</h2><p>Non-member observer states can participate in General Assembly debates and have permanent observer missions, but they cannot vote. Regional organisations and some entities also hold observer status.</p>',
 5, 'assets/img/articles/how-country-joins-un.svg', '2026-11-25', 'published', 0,
 'How Does a Country Join the United Nations? | The Big Picture',
 'The step-by-step path to UN membership: statehood, Security Council recommendation, General Assembly vote, and why some states remain outside.'),
(16, 5, 'The Big Picture Editorial Desk', 'How Does the Suez Canal Work?', 'how-suez-canal-works',
 'No locks, one lane for most of its length, and a parallel channel. The Suez Canal is a simple idea with a complicated operation.',
 '<p>The Suez Canal is a sea-level canal: it has no locks because the Mediterranean and the Red Sea are at almost the same height. Ships sail directly through a 193-kilometre channel cut through desert and lake.</p><h2>The route</h2><p>From north to south, the canal runs from Port Said on the Mediterranean through Lake Manzala, the 78-kilometre eastern branch, Lake Timsah, the Great Bitter Lake and the Little Bitter Lake, then through the 162-kilometre southern section to Port Tawfiq and Suez on the Red Sea. The canal is owned and operated by the Suez Canal Authority (SCA), an Egyptian state body.</p><h2>Traffic in one convoy</h2><p>Most of the canal is a single channel, so ships travel in convoys in both directions. Northbound convoys typically enter at Suez in the early morning; southbound convoys enter at Port Said later in the day. Ships wait in the Great Bitter Lake and at anchorages until the channel is clear. The SCA reports that the average transit time is around 11–14 hours, excluding waiting.</p><h2>Tolls</h2><p>The canal is a major source of foreign currency for Egypt. Tolls are set by the SCA and vary by ship type, size, draft and cargo; they can run into hundreds of thousands of dollars for a large container ship. In 2015, Egypt opened a 35-kilometre parallel channel to allow two-way traffic in part of the canal and to reduce waiting times.</p><h2>The SUMED pipeline</h2><p>The Suez-Mediterranean (SUMED) pipeline runs parallel to the canal from Ain Sukhna on the Red Sea to Sidi Kerir near Alexandria. It carries crude oil and offers a partial bypass for tankers that cannot or prefer not to transit the canal.</p><h2>Why ships still use it</h2><p>Routing around Africa adds roughly 7,000 kilometres and around ten days to an Asia–Europe voyage. For container ships on tight schedules, the canal toll is usually cheaper than the extra fuel, time and charter cost — unless security risks make the Red Sea route too dangerous.</p><p>Read the <a href="/article/suez-canal-timeline">Suez Canal timeline</a> for the political history.</p>',
 4, 'assets/img/articles/how-suez-canal-works.svg', '2026-09-08', 'published', 0,
 'How Does the Suez Canal Work? Locks, Convoys and Tolls | The Big Picture',
 'How the Suez Canal works: sea-level design, northbound and southbound convoys, transit times, tolls and the SUMED pipeline bypass.');
-- ------------------------------------------------------------
-- Admin users (DEMO credentials — change immediately after install)
-- admin  / BigPicture#Admin2026!   (super_admin)
-- editor / BigPicture#Editor2026!  (editor)
-- shop   / BigPicture#Shop2026!    (shop_manager)
-- ------------------------------------------------------------
INSERT INTO admin_users (id, name, username, email, password_hash, role, is_active) VALUES
(1, 'Maya Patel', 'admin', 'editor@thebigpicture.example', '$2y$12$ufC4Apa/7kVqAE4KB6JyjulguVfp6aekgJnHYMBhAyAy.X/4Ah3kq', 'super_admin', 1),
(2, 'Daniel Okafor', 'editor', 'daniel@thebigpicture.example', '$2y$12$LlxlLj5jg1AGTz2EkE/ieOciQFWIDuuzycpeGj2HuxiEuNvqUO/wm', 'editor', 1),
(3, 'Priya Raman', 'shop', 'shop@thebigpicture.example', '$2y$12$nV1GGi.S9KENnD33yWkcgOMdSRhIn3dRk6frWOhaOv3pLGXwb6FO6', 'shop_manager', 1);

-- ------------------------------------------------------------
-- Merchandise
-- ------------------------------------------------------------
INSERT INTO products (id, product_category, name, slug, short_description, description, price, compare_at_price, sku, sizes, badge, is_featured, stock_quantity, status, seo_title, seo_description) VALUES
(1, 'Apparel', 'The Big Picture T-Shirt', 'the-big-picture-t-shirt',
 'Heavyweight organic cotton tee with a minimal contour-line emblem and the tagline on the back.',
 '<p>A everyday tee for people who look closer. Made from 220 gsm organic cotton with a relaxed unisex fit, a ribbed collar and a soft-hand print that will not crack after a few washes.</p><ul><li><strong>Fabric:</strong> 100% organic cotton, 220 gsm</li><li><strong>Fit:</strong> relaxed unisex — size down for a closer fit</li><li><strong>Print:</strong> water-based ink, front emblem and back tagline</li><li><strong>Care:</strong> machine wash cold inside out, tumble dry low</li></ul><p>Colour: midnight navy with gold and white detail. Printed in small batches.</p>',
 34.00, 40.00, 'TBP-TEE-001', 'S,M,L,XL,XXL', 'Bestseller', 1, 140, 'active',
 'The Big Picture T-Shirt | Official Merchandise', 'Organic cotton midnight navy T-shirt with the Big Picture contour emblem and “See the connections behind the headlines” back print.'),
(2, 'Accessories', 'The Big Picture Cap', 'the-big-picture-cap',
 'Structured six-panel cap in midnight navy with an embroidered gold meridian mark.',
 '<p>A low-profile, structured cap that works in the field and in the city. The front carries a tonal embroidered contour mark; the back closes with a brass slide buckle and a small woven tag.</p><ul><li><strong>Material:</strong> brushed cotton twill</li><li><strong>Fit:</strong> one size, adjustable 54–60 cm</li><li><strong>Details:</strong> curved brim, stitched eyelets, brass buckle</li><li><strong>Care:</strong> spot clean only</li></ul>',
 28.00, NULL, 'TBP-CAP-001', 'One Size', NULL, 1, 85, 'active',
 'The Big Picture Cap | Official Merchandise', 'Midnight navy six-panel cap with embroidered gold meridian mark. Adjustable, structured and made for field days.'),
(3, 'Prints', 'South Sudan Documentary Poster', 'south-sudan-documentary-poster',
 'Museum-grade giclée print of our South Sudan documentary key art. Signed edition of 250.',
 '<p>The key art from <em>South Sudan: Independent, But at Peace?</em>, printed on 250 gsm archival matte paper with pigment inks. The composition layers the White Nile, the Sudd wetlands and a hand-drawn contour map of the Nile basin.</p><ul><li><strong>Paper:</strong> 250 gsm archival matte, FSC-certified</li><li><strong>Inks:</strong> pigment-based, fade resistant for 100+ years</li><li><strong>Sizes:</strong> A2 (42 × 59.4 cm) or A1 (59.4 × 84.1 cm)</li><li><strong>Shipping:</strong> rolled in a recycled kraft tube</li></ul><p>Every print is checked and numbered by hand before dispatch.</p>',
 24.00, NULL, 'TBP-PRINT-SSD', 'A2,A1', 'Limited print', 1, 250, 'active',
 'South Sudan Documentary Poster | The Big Picture', 'Archival giclée poster of the South Sudan: Independent, But at Peace? key art, printed on 250 gsm matte paper in A2 and A1.'),
(4, 'Apparel', '“See the Connections” Hoodie', 'see-the-connections-hoodie',
 'Brushed-back fleece hoodie with the full tagline embroidered across the chest.',
 '<p>Our warmest piece. A heavyweight brushed-back fleece hoodie with a double-layer hood, kangaroo pocket and gold embroidered lettering reading “See the connections behind the headlines.”</p><ul><li><strong>Fabric:</strong> 80% organic cotton, 20% recycled polyester, 350 gsm</li><li><strong>Fit:</strong> relaxed unisex</li><li><strong>Details:</strong> metal eyelets, flat drawcords, ribbed cuffs</li><li><strong>Care:</strong> wash cold, dry flat to protect the embroidery</li></ul>',
 64.00, NULL, 'TBP-HOOD-001', 'S,M,L,XL,XXL', 'New', 1, 70, 'active',
 '“See the Connections” Hoodie | The Big Picture', 'Heavyweight organic cotton hoodie with gold embroidered Big Picture tagline. Relaxed unisex fit, midnight navy.'),
(5, 'Home & Living', 'Map-Themed Mug', 'map-themed-mug',
 'Ceramic mug wrapped in a detailed contour map of the Nile basin. Dishwasher safe.',
 '<p>Start the morning with a geography lesson. This 11 oz or 15 oz ceramic mug carries a wrap-around contour map of the Nile basin on a midnight navy glaze, with a gold interior rim and a white “The Big Picture” wordmark on the base.</p><ul><li><strong>Material:</strong> glossy ceramic, lead-free glaze</li><li><strong>Capacity:</strong> 11 oz (325 ml) or 15 oz (440 ml)</li><li><strong>Care:</strong> dishwasher and microwave safe</li></ul>',
 18.00, 22.00, 'TBP-MUG-001', '11oz,15oz', NULL, 1, 200, 'active',
 'Map-Themed Mug | Nile Basin Contour Map | The Big Picture', 'Midnight navy ceramic mug with a wrap-around contour map of the Nile basin and gold rim. Available in 11 oz and 15 oz.'),
(6, 'Stationery', 'The Big Picture Notebook', 'the-big-picture-notebook',
 'A5 lay-flat notebook with dot-grid pages, a world time-zone spread and a back-pocket map.',
 '<p>For notes, sketches and half-formed theories. The Big Picture notebook is A5, lay-flat bound and filled with 160 numbered dot-grid pages on 100 gsm cream paper. The inside covers carry a world time-zone reference and a simplified map of global chokepoints.</p><ul><li><strong>Size:</strong> A5 (14.8 × 21 cm)</li><li><strong>Pages:</strong> 160 dot-grid, numbered</li><li><strong>Binding:</strong> exposed lay-flat sewn binding</li><li><strong>Extras:</strong> ribbon marker, back pocket, elastic closure</li></ul>',
 16.00, NULL, 'TBP-NOTE-001', 'A5', NULL, 0, 160, 'active',
 'The Big Picture Notebook | A5 Dot-Grid Journal', 'A5 lay-flat dot-grid notebook with 160 numbered pages, time-zone reference spread and back-pocket map.'),
(7, 'Accessories', 'Sticker Pack', 'sticker-pack',
 'Seven weatherproof vinyl stickers: logo, meridian mark, chokepoints, deserts and more.',
 '<p>Seven die-cut vinyl stickers for laptops, water bottles and field notebooks. Each pack includes the contour logo, the gold meridian mark, a “See the connections” wordmark, the world chokepoints map, the deserts of the world diagram, the Nile basin outline and the South Sudan documentary mark.</p><ul><li><strong>Material:</strong> weatherproof matte vinyl</li><li><strong>Finish:</strong> scratch and UV resistant</li><li><strong>Size:</strong> 5–8 cm each</li><li><strong>Pack:</strong> 7 stickers, plastic-free packaging</li></ul>',
 9.00, NULL, 'TBP-STICK-001', 'One Size', 'Stocking filler', 1, 400, 'active',
 'The Big Picture Sticker Pack | 7 Vinyl Stickers', 'Seven weatherproof vinyl stickers featuring Big Picture maps, marks and wordmarks. Plastic-free packaging.');

INSERT INTO product_images (product_id, image_path, alt_text, sort_order, is_primary) VALUES
(1, 'assets/img/products/tshirt.svg', 'Midnight navy Big Picture T-shirt with gold contour emblem on a charcoal background', 1, 1),
(2, 'assets/img/products/cap.svg', 'Midnight navy Big Picture cap with embroidered gold meridian mark', 1, 1),
(3, 'assets/img/products/poster.svg', 'South Sudan documentary poster showing the White Nile and contour map', 1, 1),
(4, 'assets/img/products/hoodie.svg', 'Midnight navy See the Connections hoodie with gold embroidered lettering', 1, 1),
(5, 'assets/img/products/mug.svg', 'Midnight navy map-themed mug with gold rim and Nile basin contour lines', 1, 1),
(6, 'assets/img/products/notebook.svg', 'A5 lay-flat Big Picture notebook in midnight navy with gold meridian mark', 1, 1),
(7, 'assets/img/products/stickers.svg', 'Seven Big Picture vinyl stickers arranged on a dark background', 1, 1);

-- ------------------------------------------------------------
-- Demo orders (clearly marked; no payment has been taken)
-- ------------------------------------------------------------
INSERT INTO orders (id, order_number, customer_name, customer_email, shipping_address, city, postal_code, country, subtotal, shipping, total, currency, status, payment_method, payment_status, notes, created_at) VALUES
(1, 'TBP-2026-0001', 'Amina Hassan', 'amina.hassan@example.com', '14 Riverside Drive', 'Nairobi', '00100', 'Kenya', 58.00, 6.00, 64.00, 'USD', 'processing', 'demo', 'demo_unpaid', 'Demo order — no payment was collected.', '2026-12-18 09:42:00'),
(2, 'TBP-2026-0002', 'James Whitfield', 'james.whitfield@example.com', '22 Harbour Street', 'Bristol', 'BS1 4QA', 'United Kingdom', 73.00, 8.00, 81.00, 'USD', 'pending', 'demo', 'demo_unpaid', 'Demo order — no payment was collected.', '2026-12-27 16:15:00');

INSERT INTO order_items (order_id, product_id, product_name, size, unit_price, quantity, line_total) VALUES
(1, 1, 'The Big Picture T-Shirt', 'L', 34.00, 1, 34.00),
(1, 3, 'South Sudan Documentary Poster', 'A2', 24.00, 1, 24.00),
(2, 4, '“See the Connections” Hoodie', 'M', 64.00, 1, 64.00),
(2, 7, 'Sticker Pack', 'One Size', 9.00, 1, 9.00);

-- ------------------------------------------------------------
-- Audience demo rows (example.com addresses only)
-- ------------------------------------------------------------
INSERT INTO newsletter_subscribers (email, name, source, status, created_at) VALUES
('reader.one@example.com', 'A Reader', 'homepage', 'subscribed', '2026-12-01 08:12:00'),
('reader.two@example.com', 'Second Reader', 'article', 'subscribed', '2026-12-08 19:30:00'),
('reader.three@example.com', 'Third Reader', 'documentary', 'subscribed', '2026-12-14 11:05:00');

INSERT INTO contact_messages (name, email, topic, subject, message, status, created_at) VALUES
('Lorna Mwangi', 'lorna.mwangi@example.com', 'corrections', 'Date check on the Suez timeline', 'Hello — the Suez article says the canal reopened in 1975. I believe the last trapped ships left in 1975 but the canal formally reopened on 5 June 1975. Could you confirm the wording? Happy to share the source I used.', 'new', '2026-12-19 13:22:00'),
('Owen Price', 'owen.price@example.com', 'business', 'Sponsorship enquiry: geography education platform', 'We run a secondary-school geography platform in the UK and would like to discuss a sponsored map series for the 2027 exam season. Could you send your media kit and audience overview?', 'read', '2026-12-21 10:08:00'),
('Dr. Ifeoma Nwachukwu', 'ifeoma.nwachukwu@example.com', 'press', 'Interview request for Nile water policy feature', 'I am writing a feature on transboundary water cooperation and would love to speak with your editorial team about the Nile episode. Deadline is 15 January.', 'new', '2026-12-28 15:47:00');

INSERT INTO support_donations (name, email, amount, frequency, message, status, created_at) VALUES
('A Friend of the Show', 'friend@example.com', 25.00, 'monthly', 'Keep making the map-led films. The Kenya episode was superb.', 'demo_recorded', '2026-12-05 10:00:00'),
('Nia from Leeds', 'nia@example.com', 15.00, 'one_time', 'For the South Sudan research trip fund.', 'demo_recorded', '2026-12-15 20:14:00');

-- ------------------------------------------------------------
-- Social channels (placeholder profile URLs — replace in Admin → Social Links)
-- ------------------------------------------------------------
INSERT INTO social_links (id, platform, label, url, handle, icon, followers_label, display_order, is_active) VALUES
(1, 'youtube', 'YouTube', 'https://www.youtube.com/@TheBigPictureExplained', '@TheBigPictureExplained', 'youtube', 'Documentaries & explainers', 1, 1),
(2, 'tiktok', 'TikTok', 'https://www.tiktok.com/@thebigpicture.explained', '@thebigpicture.explained', 'tiktok', '60-second geography', 2, 1),
(3, 'instagram', 'Instagram', 'https://www.instagram.com/thebigpicture.explained', '@thebigpicture.explained', 'instagram', 'Maps, stills & field notes', 3, 1),
(4, 'x', 'X', 'https://x.com/BigPictureExp', '@BigPictureExp', 'x', 'Analysis & updates', 4, 1),
(5, 'facebook', 'Facebook', 'https://www.facebook.com/TheBigPictureExplained', 'The Big Picture Explained', 'facebook', 'Long-form discussion', 5, 1),
(6, 'threads', 'Threads', 'https://www.threads.net/@thebigpicture.explained', '@thebigpicture.explained', 'threads', 'Behind the maps', 6, 1),
(7, 'patreon', 'Patreon', 'https://www.patreon.com/TheBigPictureExplained', 'The Big Picture Explained', 'patreon', 'Support the research', 7, 1);

-- ------------------------------------------------------------
-- Announcements (Admin → Announcements)
-- Illustrative rows covering every lifecycle state: live, scheduled,
-- draft and expired. Edit or delete them before launch.
-- ------------------------------------------------------------
INSERT INTO announcements (id, title, message, category, display_type, tone, link_label, link_url, starts_at, ends_at, priority, is_dismissible, status, created_by) VALUES
(1, 'New documentary', 'South Sudan — Independent, But at Peace? Our latest film is now streaming.', 'general', 'bar', 'gold', 'Watch now', '/documentaries', NULL, NULL, 10, 1, 'published', 1),
(2, 'Scheduled maintenance', 'We are upgrading our publishing systems on Sunday 14 March, 01:00–03:00 UTC. The site stays online, but newsletter signup and demo checkout may be briefly unavailable.', 'maintenance', 'popup', 'info', 'Contact the desk', '/contact', '2027-03-14 01:00:00', '2027-03-14 03:00:00', 20, 1, 'published', 1),
(3, 'New Year holiday schedule', 'Our editorial desk is closed on 1 January. Replies to contact and correction requests resume on 2 January.', 'holiday', 'banner', 'gold', '', '', '2026-12-31 08:00:00', '2027-01-02 08:00:00', 5, 1, 'draft', 2),
(4, 'Service interruption — resolved', 'Map tiles and the documentary player were unavailable for about 25 minutes on 20 December. Everything is back to normal.', 'outage', 'bar', 'danger', '', '', '2026-12-20 06:00:00', '2026-12-20 12:00:00', 0, 1, 'published', 1);

-- ------------------------------------------------------------
-- Site settings
-- ------------------------------------------------------------
INSERT INTO site_settings (setting_key, setting_value, setting_group) VALUES
('site_name', 'The Big Picture', 'general'),
('site_subtitle', 'The Big Picture Explained', 'general'),
('site_tagline', 'See the connections behind the headlines.', 'general'),
('site_description', 'Explore geography, history, politics, science, and global events through cinematic documentaries, original maps, and clear explainers from The Big Picture.', 'general'),
('contact_email', 'hello@thebigpicture.example', 'contact'),
('business_email', 'partnerships@thebigpicture.example', 'contact'),
('corrections_email', 'corrections@thebigpicture.example', 'contact'),
('press_email', 'press@thebigpicture.example', 'contact'),
('support_email', 'support@thebigpicture.example', 'contact'),
('patreon_url', 'https://www.patreon.com/TheBigPictureExplained', 'support'),
('buymeacoffee_url', 'https://www.buymeacoffee.com/TheBigPictureExplained', 'support'),
('twitter_handle', '@BigPictureExp', 'social'),
('newsletter_title', 'The Sunday Atlas', 'newsletter'),
('newsletter_blurb', 'One original map, one clear explainer and the stories behind our next film. Every Sunday. No noise, no spam, unsubscribe any time.', 'newsletter'),
('shipping_flat', '8.00', 'shop'),
('free_shipping_threshold', '75.00', 'shop'),
('currency', 'USD', 'shop'),
('demo_mode', '1', 'shop'),
('default_og_image', 'assets/img/site/og-default.png', 'seo'),
('google_site_verification', '', 'seo'),
('hero_eyebrow', 'Documentary • Original maps • Clear explainers', 'general'),
('footer_note', 'Geography • History • Science • People', 'general'),
('announcement', 'New documentary: South Sudan — Independent, But at Peace?', 'general');

SET FOREIGN_KEY_CHECKS = 1;
