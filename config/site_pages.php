<?php

/*
|--------------------------------------------------------------------------
| Page Text
|--------------------------------------------------------------------------
|
| The wording of the website's designed pages, and how administrators edit
| it under Page text. "default" is the original wording, shown until an
| administrator saves their own (see App\Support\PageText).
|
| Types: "text" is one line, "long" is one paragraph, "paragraphs" is text
| with a blank line between paragraphs, "lines" is a list with one entry per
| line, and "items" is a list of entries with their own fields. A "fixed"
| list keeps its number and order of entries, because each has its own link
| or photograph in the page.
|
*/

return [
    'about' => [
        'label' => 'About Us: Who We Are',
        'route' => 'about.index',
        'sections' => [
            'Top of the page' => [
                'title' => [
                    'label' => 'Heading',
                    'type' => 'text',
                    'default' => 'Innovating for Health, Empowering for Life.',
                ],
                'intro' => [
                    'label' => 'Introduction',
                    'type' => 'paragraphs',
                    'default' => [
                        'The Centre for Health Innovation and Community Development (CHICD) is a Nigerian nonprofit organisation committed to improving lives through health innovation, research and sustainable community development.',
                    ],
                ],
            ],
            'Who We Are' => [
                'who_title' => [
                    'label' => 'Heading',
                    'type' => 'text',
                    'default' => 'Who We Are',
                ],
                'who_text' => [
                    'label' => 'Text',
                    'type' => 'paragraphs',
                    'default' => [
                        "We bring together research, technology, behavioural approaches and community action to develop practical responses to health and development challenges. Our interests extend beyond healthcare to the conditions that influence people's well-being, including education, livelihoods, social inclusion, access to technology and the environment in which communities live.",
                        'We recognise that people and communities face different challenges. An intervention that works in one setting may not be appropriate in another. For this reason, we place importance on understanding local needs, listening to the people affected and drawing on reliable evidence before deciding how best to respond.',
                    ],
                ],
                'who_highlight' => [
                    'label' => 'Highlighted sentence',
                    'type' => 'long',
                    'default' => "CHICD works with communities, institutions and development partners to explore solutions that are practical, inclusive and capable of producing meaningful improvements in people's lives.",
                ],
            ],
            'More about CHICD' => [
                'cards' => [
                    'label' => 'Cards linking to the other About pages',
                    'type' => 'items',
                    'item' => 'card',
                    'fields' => [
                        'title' => [
                            'label' => 'Title',
                            'type' => 'text',
                        ],
                        'description' => [
                            'label' => 'Text',
                            'type' => 'long',
                        ],
                    ],
                    'fixed' => true,
                    'default' => [
                        [
                            'title' => 'Our Story',
                            'description' => 'How years of community public health service grew into an organised nonprofit.',
                        ],
                        [
                            'title' => 'Vision, Mission & Values',
                            'description' => 'What we aim to achieve and the values that guide how we work.',
                        ],
                        [
                            'title' => 'Leadership & Team',
                            'description' => 'The multidisciplinary organisation we are building and how it is led.',
                        ],
                    ],
                ],
            ],
            'Our Approach' => [
                'approach_title' => [
                    'label' => 'Heading',
                    'type' => 'text',
                    'default' => 'Our Approach',
                ],
                'approach_intro' => [
                    'label' => 'Introduction',
                    'type' => 'paragraphs',
                    'default' => [
                        'We believe meaningful development begins with understanding the people and circumstances behind the challenges being addressed.',
                    ],
                ],
                'approach' => [
                    'label' => 'Points',
                    'type' => 'items',
                    'item' => 'point',
                    'max' => 9,
                    'fields' => [
                        'title' => [
                            'label' => 'Title',
                            'type' => 'text',
                        ],
                        'paragraphs' => [
                            'label' => 'Text',
                            'type' => 'paragraphs',
                        ],
                    ],
                    'default' => [
                        [
                            'title' => 'Understanding Problems Before Developing Solutions',
                            'paragraphs' => [
                                'At CHICD, we believe that effective interventions begin with a clear understanding of the problems they are intended to address.',
                                'Communities experience challenges differently, and solutions should reflect their particular circumstances. We therefore seek to combine research evidence with local knowledge and the experiences of the people affected.',
                                'Our approach involves identifying needs, engaging communities, examining available evidence, designing appropriate responses and assessing what changes as a result of our interventions.',
                                'We recognise that some problems may require technology, while others may be better addressed through education, improved services, behavioural interventions, economic opportunities or changes in policy and practice. The nature of the problem should guide the response.',
                            ],
                        ],
                        [
                            'title' => 'Research and Evidence',
                            'paragraphs' => [
                                'Research is an important part of how CHICD understands challenges and develops interventions.',
                                'Our areas of interest include needs assessments, health and development research, surveys, data analysis, monitoring and evaluation, programme evaluations and evidence synthesis.',
                                'We are particularly interested in research that contributes to practical decisions. Findings should help organisations and communities understand what needs to change, which interventions are appropriate, and how to improve existing approaches.',
                            ],
                        ],
                        [
                            'title' => 'Community Participation',
                            'paragraphs' => [
                                'We believe people should have a meaningful role in identifying and addressing challenges that affect their lives.',
                                'Community participation helps us understand local priorities, recognise existing strengths and develop interventions that are more responsive to the circumstances in which people live.',
                                'We seek to work with communities rather than simply deliver activities to them.',
                            ],
                        ],
                        [
                            'title' => 'Capacity Development',
                            'paragraphs' => [
                                'CHICD recognises that sustainable development relies partly on the knowledge, skills and capabilities of individuals and institutions.',
                                "Through training, mentorship, technical assistance and other capacity development initiatives, we aim to strengthen people's ability to respond to challenges, pursue opportunities and contribute to their communities.",
                            ],
                        ],
                        [
                            'title' => 'Advocacy and Policy Engagement',
                            'paragraphs' => [
                                'Some challenges cannot be adequately addressed by individual programmes alone.',
                                'Where appropriate, CHICD seeks to use research findings, community experiences and programme evidence to contribute to discussions about policies, systems and practices affecting health and development.',
                                'Our interest is in constructive engagement that supports informed decisions and practical improvements.',
                            ],
                        ],
                        [
                            'title' => 'Partnerships',
                            'paragraphs' => [
                                'We recognise that no single organisation has all the expertise, resources or reach needed to address complex community challenges.',
                                'CHICD values collaboration with communities, government institutions, academic institutions, research organisations, healthcare providers, civil society, businesses, foundations and development partners.',
                                'We seek partnerships built around shared objectives, complementary expertise and a commitment to meaningful outcomes.',
                            ],
                        ],
                    ],
                ],
            ],
            'Who We Work With' => [
                'work_with_title' => [
                    'label' => 'Heading',
                    'type' => 'text',
                    'default' => 'Who We Work With',
                ],
                'work_with_intro' => [
                    'label' => 'Introduction',
                    'type' => 'paragraphs',
                    'default' => [
                        "CHICD's work particularly focuses on individuals and communities facing barriers to essential services, knowledge and opportunities.",
                    ],
                ],
                'people_title' => [
                    'label' => 'First list: heading',
                    'type' => 'text',
                    'default' => 'People we seek to work with',
                ],
                'people_note' => [
                    'label' => 'First list: note',
                    'type' => 'text',
                    'default' => 'Depending on the programme and the needs being addressed.',
                ],
                'people' => [
                    'label' => 'First list',
                    'type' => 'lines',
                    'default' => [
                        'Children and young people',
                        'Women and families',
                        'Individuals with disabilities',
                        'People living with health conditions',
                        'Farmers',
                        'Entrepreneurs',
                        'Students',
                        'Professionals',
                        'Underserved populations',
                    ],
                ],
                'institutions_title' => [
                    'label' => 'Second list: heading',
                    'type' => 'text',
                    'default' => 'Institutions we engage with',
                ],
                'institutions_note' => [
                    'label' => 'Second list: note',
                    'type' => 'text',
                    'default' => 'Partners who help us reach and serve communities.',
                ],
                'institutions' => [
                    'label' => 'Second list',
                    'type' => 'lines',
                    'default' => [
                        'Community leaders',
                        'Schools',
                        'Healthcare facilities',
                        'Universities',
                        'Research institutions',
                        'Government agencies',
                        'Civil society organisations',
                        'Development partners',
                    ],
                ],
                'work_with_closing' => [
                    'label' => 'Closing sentence',
                    'type' => 'long',
                    'default' => 'We recognise that communities possess knowledge, capabilities and experiences that should inform the interventions designed to support them.',
                ],
            ],
            'End of the page' => [
                'cta_title' => [
                    'label' => 'Heading',
                    'type' => 'text',
                    'default' => 'Building Stronger Communities Together',
                ],
                'cta_text' => [
                    'label' => 'Text',
                    'type' => 'paragraphs',
                    'default' => [
                        'The challenges affecting health and development rarely exist in isolation. Addressing them requires careful understanding, practical ideas, appropriate resources and people willing to work together.',
                        'CHICD welcomes opportunities to collaborate on research, community interventions, innovation, capacity development and initiatives that improve the lives of underserved populations.',
                        'Our ambition is to build an organisation capable of translating knowledge into action, responding to real community needs and contributing to improvements that can endure.',
                    ],
                ],
            ],
        ],
    ],
    'story' => [
        'label' => 'About Us: Our Story',
        'route' => 'about.story',
        'sections' => [
            'Top of the page' => [
                'title' => [
                    'label' => 'Heading',
                    'type' => 'text',
                    'default' => 'Our Story',
                ],
                'intro' => [
                    'label' => 'Introduction',
                    'type' => 'paragraphs',
                    'default' => [
                        "CHICD's story began long before its formal registration. It grew from years of community public health service and a personal commitment to supporting people who struggled to access essential healthcare and educational opportunities.",
                    ],
                ],
            ],
            'The story' => [
                'story' => [
                    'label' => 'Text',
                    'type' => 'paragraphs',
                    'default' => [
                        'For approximately seven years before CHICD was registered, its founder was involved in delivering community-based public health services, particularly among people living with HIV in rural communities across Akwa Ibom and Ekiti States. Working in these communities provided firsthand experience of the challenges associated with accessing healthcare, obtaining reliable health information and meeting basic needs.',
                        'These experiences strengthened a commitment to helping people beyond formal professional responsibilities. Over time, the founder began providing personal charitable assistance to vulnerable individuals, particularly by contributing to healthcare expenses and supporting their educational needs. Friends who shared this commitment also contributed resources, making it possible to extend assistance to more people.',
                        'As these efforts continued, it became increasingly clear that responding to individual needs, while important, could not adequately address the wider conditions contributing to poor health, limited opportunities and social disadvantage. There was a need to build something more structured that could bring together people, knowledge, resources and partnerships to address community challenges more sustainably.',
                        'This thinking led to the formal registration of the Centre for Health Innovation and Community Development in July, 2026.',
                        'The establishment of CHICD marked a transition from personally supported charitable activities to an organised nonprofit institution with a broader commitment to research, innovation, health improvement and community development.',
                    ],
                ],
                'quote' => [
                    'label' => 'Quotation',
                    'type' => 'long',
                    'default' => 'Meaningful development requires more than identifying problems. It requires understanding the people affected, working with them to develop appropriate responses and strengthening their ability to build better futures.',
                ],
            ],
            'Our Journey' => [
                'journey_title' => [
                    'label' => 'Heading',
                    'type' => 'text',
                    'default' => 'Our Journey',
                ],
                'journey' => [
                    'label' => 'Milestones',
                    'type' => 'items',
                    'item' => 'milestone',
                    'max' => 8,
                    'fields' => [
                        'period' => [
                            'label' => 'When',
                            'type' => 'text',
                        ],
                        'title' => [
                            'label' => 'Title',
                            'type' => 'text',
                        ],
                        'description' => [
                            'label' => 'Text',
                            'type' => 'long',
                        ],
                    ],
                    'default' => [
                        [
                            'period' => 'Around 2019',
                            'title' => 'Community Public Health Experience',
                            'description' => "The founder's involvement in community public health services, particularly among people living with HIV in rural communities across Akwa Ibom and Ekiti States, helped shape an understanding of the health and social challenges affecting underserved populations.",
                        ],
                        [
                            'period' => 'Following Years',
                            'title' => 'Personal Charitable Support',
                            'description' => 'The commitment to community service grew into personally funded assistance with healthcare expenses and educational needs. Contributions from friends helped sustain these charitable efforts.',
                        ],
                        [
                            'period' => 'July 2026',
                            'title' => 'Formal Registration of CHICD',
                            'description' => 'CHICD was formally registered to provide an institutional foundation for structured programmes, research, partnerships and sustainable community development initiatives.',
                        ],
                        [
                            'period' => '2026 and Beyond',
                            'title' => 'Building for Sustainable Impact',
                            'description' => 'CHICD is developing the organisational capacity, programmes and partnerships needed to translate its founding commitment into coordinated, evidence-informed interventions.',
                        ],
                    ],
                ],
            ],
            'End of the page' => [
                'cta_title' => [
                    'label' => 'Heading',
                    'type' => 'text',
                    'default' => 'Be part of the next chapter',
                ],
                'cta_text' => [
                    'label' => 'Text',
                    'type' => 'paragraphs',
                    'default' => [
                        'CHICD welcomes people and organisations who share our commitment to improving lives through health innovation and community development.',
                    ],
                ],
            ],
        ],
    ],
    'values' => [
        'label' => 'About Us: Vision, Mission & Values',
        'route' => 'about.values',
        'sections' => [
            'Top of the page' => [
                'title' => [
                    'label' => 'Heading',
                    'type' => 'text',
                    'default' => 'Vision, Mission & Values',
                ],
            ],
            'Vision and mission' => [
                'vision_title' => [
                    'label' => 'Vision: heading',
                    'type' => 'text',
                    'default' => 'Our Vision',
                ],
                'vision' => [
                    'label' => 'Vision',
                    'type' => 'long',
                    'default' => 'To be a leading organisation that advances innovative solutions and empowers communities to achieve healthier lives and sustainable development.',
                ],
                'mission_title' => [
                    'label' => 'Mission: heading',
                    'type' => 'text',
                    'default' => 'Our Mission',
                ],
                'mission' => [
                    'label' => 'Mission',
                    'type' => 'long',
                    'default' => 'To improve lives through health innovation, research, technology and inclusive community development initiatives that expand knowledge, strengthen capacity and create sustainable opportunities for individuals and communities.',
                ],
            ],
            'Our Values' => [
                'values_title' => [
                    'label' => 'Heading',
                    'type' => 'text',
                    'default' => 'Our Values',
                ],
                'values_intro' => [
                    'label' => 'Introduction',
                    'type' => 'paragraphs',
                    'default' => [
                        'Our values guide how we engage with communities, manage resources, build partnerships and assess the work we undertake.',
                    ],
                ],
                'values' => [
                    'label' => 'Values',
                    'type' => 'items',
                    'item' => 'value',
                    'fields' => [
                        'title' => [
                            'label' => 'Title',
                            'type' => 'text',
                        ],
                        'description' => [
                            'label' => 'Text',
                            'type' => 'long',
                        ],
                    ],
                    'max' => 12,
                    'default' => [
                        [
                            'title' => 'Integrity',
                            'description' => 'We uphold honesty, ethical conduct and accountability in our decisions, relationships and use of resources.',
                        ],
                        [
                            'title' => 'Innovation',
                            'description' => 'We remain open to new ideas, technologies and practical approaches that can improve how health and development challenges are addressed.',
                        ],
                        [
                            'title' => 'Evidence',
                            'description' => 'We value research, reliable information and critical assessment. Our decisions should be informed by what is known about a problem and strengthened by what we learn through implementation.',
                        ],
                        [
                            'title' => 'Inclusion',
                            'description' => 'We recognise that opportunities and essential services are not equally accessible to everyone. We seek to understand and address barriers that prevent individuals and communities from participating fully in development.',
                        ],
                        [
                            'title' => 'Empowerment',
                            'description' => "We believe meaningful support should strengthen people's knowledge, abilities and opportunities, enabling them to make decisions and improve their circumstances.",
                        ],
                        [
                            'title' => 'Respect',
                            'description' => 'We recognise the dignity, experiences and perspectives of every individual and community with whom we work.',
                        ],
                        [
                            'title' => 'Collaboration',
                            'description' => 'We value the contributions of communities, professionals, institutions and development partners. Complex challenges often require different forms of expertise and shared responsibility.',
                        ],
                        [
                            'title' => 'Impact',
                            'description' => "We are concerned with the difference our work makes in people's lives. We seek meaningful improvements, measurable where appropriate and capable of lasting beyond individual activities.",
                        ],
                    ],
                ],
            ],
        ],
    ],
    'surl' => [
        'label' => 'Our Work: Show Up Ready to Learn (SURL)',
        'route' => 'work.surl',
        'sections' => [
            'Top of the page' => [
                'title' => [
                    'label' => 'Heading',
                    'type' => 'text',
                    'default' => 'Every Child Deserves to Show Up Ready to Learn',
                ],
                'intro' => [
                    'label' => 'Introduction',
                    'type' => 'paragraphs',
                    'default' => [
                        'Show Up Ready to Learn (SURL) is an education initiative of the Centre for Health Innovation and Community Development (CHICD), dedicated to removing practical barriers to education and helping children participate in school with dignity, confidence and the resources they need.',
                    ],
                ],
            ],
            'Why SURL' => [
                'why_title' => [
                    'label' => 'Heading',
                    'type' => 'text',
                    'default' => 'Removing practical barriers to school',
                ],
                'why_text' => [
                    'label' => 'Text',
                    'type' => 'paragraphs',
                    'default' => [
                        "For some children, access to education is affected not only by the availability of schools but also by difficulties obtaining basic school necessities. These challenges can affect children's comfort, confidence and participation in the school environment.",
                        'SURL seeks to respond to such barriers through targeted educational support and community engagement.',
                    ],
                ],
                'quote' => [
                    'label' => 'Highlighted sentence',
                    'type' => 'long',
                    'default' => 'By helping address this practical need, the project seeks to promote dignity, reduce a material barrier to school participation and support children from disadvantaged backgrounds.',
                ],
                'quote_caption' => [
                    'label' => 'Caption under it',
                    'type' => 'text',
                    'default' => 'Rural School Uniform Project',
                ],
            ],
            'Our Projects' => [
                'projects_title' => [
                    'label' => 'Heading',
                    'type' => 'text',
                    'default' => 'How SURL helps children learn',
                ],
                'projects' => [
                    'label' => 'Projects',
                    'type' => 'items',
                    'item' => 'project',
                    'fields' => [
                        'title' => [
                            'label' => 'Title',
                            'type' => 'text',
                        ],
                        'description' => [
                            'label' => 'Text',
                            'type' => 'long',
                        ],
                    ],
                    'max' => 9,
                    'default' => [
                        [
                            'title' => 'Rural School Uniform Project',
                            'description' => 'Providing appropriate school uniforms for children in underserved rural communities, helping to address a basic need that can affect their school experience.',
                        ],
                        [
                            'title' => 'School Essentials Project',
                            'description' => 'Supporting children with school bags, exercise books, writing materials and other basic learning necessities.',
                        ],
                        [
                            'title' => 'Ready to Read',
                            'description' => 'Promoting reading through age-appropriate books, reading activities and access to learning resources.',
                        ],
                        [
                            'title' => 'Digital Learning Access',
                            'description' => 'Helping underserved schools and learners access basic digital learning opportunities and relevant technology.',
                        ],
                        [
                            'title' => "Girls' Education and Dignity",
                            'description' => "Addressing practical barriers affecting girls' educational participation through essential support, health education and community engagement.",
                        ],
                        [
                            'title' => 'Back to School Support',
                            'description' => 'Supporting efforts to help children who have experienced interruptions in schooling reconnect with educational opportunities.',
                        ],
                    ],
                ],
            ],
            'End of the page' => [
                'cta_title' => [
                    'label' => 'Heading',
                    'type' => 'text',
                    'default' => 'Help a Child Show Up Ready to Learn',
                ],
                'cta_text' => [
                    'label' => 'Text',
                    'type' => 'paragraphs',
                    'default' => [
                        'You can support SURL by sponsoring school necessities, making a donation, volunteering or partnering with CHICD.',
                    ],
                ],
            ],
        ],
    ],
    'programmes' => [
        'label' => 'Flagship programme summaries',
        'route' => 'work.index',
        'sections' => [
            'Programme summaries' => [
                'programmes' => [
                    'label' => 'Flagship programmes',
                    'type' => 'items',
                    'item' => 'programme',
                    'fixed' => true,
                    'fields' => [
                        'name' => [
                            'label' => 'Name',
                            'type' => 'text',
                        ],
                        'tagline' => [
                            'label' => 'Tagline',
                            'type' => 'text',
                        ],
                        'summary' => [
                            'label' => 'Summary',
                            'type' => 'paragraphs',
                        ],
                    ],
                    'default' => [
                        [
                            'name' => 'Show Up Ready to Learn (SURL)',
                            'tagline' => 'Supporting Educational Participation and Dignity',
                            'summary' => [
                                "Show Up Ready to Learn (SURL) is CHICD's education initiative focused on addressing practical barriers that affect children's participation in school, particularly in underserved communities.",
                                'Through interventions such as the Rural School Uniform Project, SURL seeks to help children access basic school necessities and participate in education with greater dignity and confidence.',
                            ],
                        ],
                        [
                            'name' => 'Safe Housing Programme for Vulnerable Adults',
                            'tagline' => 'Providing Safety, Shelter and Dignity',
                            'summary' => [
                                "CHICD's Safe Housing Programme provides temporary accommodation for vulnerable adults who need a safe and supportive place to stay.",
                                'The programme offers a structured residential environment that prioritises safety, privacy, independence and personal dignity. It provides accommodation and basic housing support for eligible adults while respecting their autonomy and individual circumstances.',
                                'Admission is restricted to adults aged 18 years and above and is subject to eligibility and safety assessments. The facility does not operate as a medical or residential treatment centre.',
                            ],
                        ],
                    ],
                ],
            ],
        ],
        'note' => 'Shown on the home page, Our Work, Support Our Programmes and the website footer.',
    ],
    'safe_housing' => [
        'label' => 'Our Work: Safe Housing',
        'route' => 'work.safe-housing',
        'sections' => [
            'Top of the page' => [
                'title' => [
                    'label' => 'Heading',
                    'type' => 'text',
                    'default' => 'A Safe Place. A Dignified Stay.',
                ],
                'intro' => [
                    'label' => 'Introduction',
                    'type' => 'paragraphs',
                    'default' => [
                        "CHICD's Safe Housing Programme provides temporary accommodation for vulnerable and marginalised adults experiencing housing insecurity, social exclusion, discrimination or circumstances that place their safety and well-being at risk.",
                        'The programme offers a respectful residential environment where eligible adults can access basic accommodation while maintaining their privacy, dignity and independence.',
                    ],
                ],
            ],
            'Emergency notice' => [
                'emergency_lead' => [
                    'label' => 'Opening words, in bold',
                    'type' => 'text',
                    'default' => 'If you are in immediate danger,',
                ],
                'emergency_text' => [
                    'label' => 'Notice',
                    'type' => 'long',
                    'hint' => 'The number 112 becomes a link that phones it.',
                    'default' => 'please call the national emergency number 112 or go to the nearest police station or hospital. This enquiry form is not monitored around the clock.',
                ],
            ],
            'Who We Support' => [
                'who_title' => [
                    'label' => 'Heading',
                    'type' => 'text',
                    'default' => 'Who We Support',
                ],
                'who_text' => [
                    'label' => 'Text',
                    'type' => 'paragraphs',
                    'default' => [
                        'The programme is intended for adults aged 18 years and above who need temporary accommodation because of housing-related vulnerability.',
                    ],
                ],
                'who_highlight' => [
                    'label' => 'Highlighted sentence',
                    'type' => 'long',
                    'default' => 'Eligibility is determined by individual circumstances, not membership of a particular group alone.',
                ],
                'who_list_title' => [
                    'label' => 'List: heading',
                    'type' => 'text',
                    'default' => 'This may include',
                ],
                'who_list' => [
                    'label' => 'List',
                    'type' => 'lines',
                    'default' => [
                        'Survivors of domestic violence, abuse or exploitation who require temporary shelter.',
                        'Adults experiencing homelessness, displacement or serious housing insecurity.',
                        'People living with HIV or other stigmatised health conditions who experience housing-related exclusion.',
                        'LGBTQ+ adults experiencing rejection, discrimination, threats or displacement.',
                        'Persons with disabilities facing housing insecurity, where their needs can be safely accommodated.',
                        'Other marginalised adults experiencing circumstances that make access to safe accommodation difficult.',
                    ],
                ],
            ],
            'What We Provide' => [
                'provide_title' => [
                    'label' => 'Heading',
                    'type' => 'text',
                    'default' => 'What We Provide',
                ],
                'provide' => [
                    'label' => 'Points',
                    'type' => 'items',
                    'item' => 'point',
                    'fields' => [
                        'title' => [
                            'label' => 'Title',
                            'type' => 'text',
                        ],
                        'description' => [
                            'label' => 'Text',
                            'type' => 'long',
                        ],
                    ],
                    'max' => 8,
                    'default' => [
                        [
                            'title' => 'Safe Accommodation',
                            'description' => 'Temporary residential shelter within a structured environment.',
                        ],
                        [
                            'title' => 'Privacy and Dignity',
                            'description' => 'Respectful accommodation arrangements and confidential handling of personal information.',
                        ],
                        [
                            'title' => 'Independent Living',
                            'description' => 'A residential setting that respects personal autonomy and individual responsibility.',
                        ],
                        [
                            'title' => 'Basic Housing Support',
                            'description' => 'Accommodation and basic residential facilities during an approved stay.',
                        ],
                    ],
                ],
            ],
            'Admission and eligibility' => [
                'admission_title' => [
                    'label' => 'Heading',
                    'type' => 'text',
                    'default' => 'Admission and Eligibility',
                ],
                'admission_text' => [
                    'label' => 'Text',
                    'type' => 'paragraphs',
                    'default' => [
                        'Applicants must be aged 18 years or above and require temporary accommodation.',
                        "Admission is subject to an individual eligibility and safety assessment, accommodation availability and the programme's capacity to meet the applicant's needs.",
                    ],
                ],
                'note_title' => [
                    'label' => 'Note: heading',
                    'type' => 'text',
                    'default' => 'Please note',
                ],
                'note_text' => [
                    'label' => 'Note',
                    'type' => 'long',
                    'default' => 'Residents must be able to manage their personal care and medication independently. The programme does not provide clinical treatment, nursing care or continuous personal assistance.',
                ],
            ],
            'Confidential enquiries' => [
                'enquiry_title' => [
                    'label' => 'Heading',
                    'type' => 'text',
                    'default' => 'Make a Confidential Enquiry',
                ],
                'enquiry_text' => [
                    'label' => 'Text',
                    'type' => 'paragraphs',
                    'default' => [
                        "All accommodation enquiries are handled with attention to privacy, dignity and safety. The residential facility's location is not publicly disclosed.",
                        'Individuals, organisations and relevant service providers may contact CHICD to enquire about the programme, discuss eligibility or explore appropriate forms of support and collaboration.',
                    ],
                ],
                'enquiry_tips' => [
                    'label' => 'Tips beside the form',
                    'type' => 'lines',
                    'default' => [
                        'You may use a first name or the name you prefer.',
                        'Share only what you are comfortable sharing.',
                        'Tell us the safest way to contact you.',
                    ],
                ],
            ],
            'End of the page' => [
                'cta_title' => [
                    'label' => 'Heading',
                    'type' => 'text',
                    'default' => 'Help Keep a Safe Place Available',
                ],
                'cta_text' => [
                    'label' => 'Text',
                    'type' => 'paragraphs',
                    'default' => [
                        'Your support helps CHICD maintain temporary accommodation and essential residential facilities for vulnerable and marginalised adults.',
                    ],
                ],
            ],
        ],
    ],
    'get_involved' => [
        'label' => 'Get Involved',
        'route' => 'get-involved.index',
        'sections' => [
            'Top of the page' => [
                'title' => [
                    'label' => 'Heading',
                    'type' => 'text',
                    'default' => 'Together, We Can Create Lasting Change',
                ],
                'intro' => [
                    'label' => 'Introduction',
                    'type' => 'paragraphs',
                    'default' => [
                        'Meaningful community development requires people, organisations and institutions working together.',
                        'At CHICD, we welcome individuals, businesses, researchers and development partners who share our commitment to improving health, expanding opportunities and strengthening communities.',
                    ],
                ],
            ],
            'Ways to Get Involved' => [
                'ways_title' => [
                    'label' => 'Heading',
                    'type' => 'text',
                    'default' => 'Ways to Get Involved',
                ],
                'ways' => [
                    'label' => 'Cards',
                    'type' => 'items',
                    'item' => 'card',
                    'fields' => [
                        'title' => [
                            'label' => 'Title',
                            'type' => 'text',
                        ],
                        'description' => [
                            'label' => 'Text',
                            'type' => 'long',
                        ],
                    ],
                    'fixed' => true,
                    'default' => [
                        [
                            'title' => 'Partner With CHICD',
                            'description' => 'Collaborate on health innovation, research, education, community development and sustainable livelihood initiatives.',
                        ],
                        [
                            'title' => 'Volunteer With Us',
                            'description' => 'Contribute your skills, knowledge and time to programmes that support individuals and communities.',
                        ],
                        [
                            'title' => 'Support a Programme',
                            'description' => 'Contribute to initiatives such as Show Up Ready to Learn (SURL) and the Safe Housing Programme.',
                        ],
                        [
                            'title' => 'Opportunities',
                            'description' => 'Volunteer roles, research opportunities, internships, vacancies and consultancies currently open at CHICD.',
                        ],
                        [
                            'title' => 'Research & Academic Collaboration',
                            'description' => 'Work with CHICD on community-based research, behavioural science, health innovation and evidence-informed interventions.',
                        ],
                        [
                            'title' => 'Corporate & Institutional Partnerships',
                            'description' => 'Support community initiatives through corporate social responsibility, technical assistance, sponsorship and institutional collaboration.',
                        ],
                    ],
                ],
            ],
            'End of the page' => [
                'cta_title' => [
                    'label' => 'Heading',
                    'type' => 'text',
                    'default' => 'Have an idea, project or partnership opportunity?',
                ],
                'cta_text' => [
                    'label' => 'Text',
                    'type' => 'paragraphs',
                    'default' => [
                        'We would love to explore how we can work together to create meaningful community impact.',
                    ],
                ],
            ],
        ],
    ],
    'volunteer' => [
        'label' => 'Get Involved: Volunteering',
        'route' => 'get-involved.volunteer',
        'sections' => [
            'Top of the page' => [
                'title' => [
                    'label' => 'Heading',
                    'type' => 'text',
                    'default' => 'Volunteer With Us',
                ],
                'intro' => [
                    'label' => 'Introduction',
                    'type' => 'paragraphs',
                    'default' => [
                        'Contribute your skills, knowledge and time to programmes that support individuals and communities.',
                    ],
                ],
            ],
            'How you can help' => [
                'help_title' => [
                    'label' => 'Heading',
                    'type' => 'text',
                    'default' => 'Every contribution counts',
                ],
                'help_intro' => [
                    'label' => 'Introduction',
                    'type' => 'paragraphs',
                    'default' => [
                        'As programmes develop, CHICD seeks to engage professionals, volunteers and technical partners according to the expertise required.',
                    ],
                ],
                'help' => [
                    'label' => 'Points',
                    'type' => 'items',
                    'item' => 'point',
                    'fields' => [
                        'title' => [
                            'label' => 'Title',
                            'type' => 'text',
                        ],
                        'description' => [
                            'label' => 'Text',
                            'type' => 'long',
                        ],
                    ],
                    'max' => 9,
                    'default' => [
                        [
                            'title' => 'Your skills',
                            'description' => 'Professional expertise in areas such as public health, research, education, communications or operations.',
                        ],
                        [
                            'title' => 'Your knowledge',
                            'description' => 'Experience and insight that can strengthen programme design and community engagement.',
                        ],
                        [
                            'title' => 'Your time',
                            'description' => 'Hands-on support for community activities, outreach and programme delivery.',
                        ],
                    ],
                ],
            ],
            'Open roles' => [
                'roles_title' => [
                    'label' => 'Heading',
                    'type' => 'text',
                    'default' => 'Volunteer opportunities',
                ],
                'roles_intro' => [
                    'label' => 'Introduction',
                    'type' => 'paragraphs',
                    'default' => [
                        'Roles we are recruiting volunteers for now. You can also apply below to tell us where you would like to help.',
                    ],
                ],
            ],
            'Application form' => [
                'apply_title' => [
                    'label' => 'Heading',
                    'type' => 'text',
                    'default' => 'Apply to volunteer',
                ],
                'apply_text' => [
                    'label' => 'Text',
                    'type' => 'paragraphs',
                    'default' => [
                        'Tell us a little about yourself, the skills you would like to contribute and the kind of work that interests you. A member of our team will be in touch.',
                    ],
                ],
                'areas' => [
                    'label' => 'Choices for "Area of interest"',
                    'type' => 'lines',
                    'max_length' => 160,
                    'default' => [
                        'Show Up Ready to Learn (SURL)',
                        'Safe Housing Programme',
                        'Research and data',
                        'Health education and outreach',
                        'Communications and media',
                        'Fundraising and events',
                        'Wherever I am most useful',
                    ],
                ],
            ],
        ],
    ],
    'partnerships' => [
        'label' => 'Get Involved: Partnerships',
        'route' => 'get-involved.partnerships',
        'sections' => [
            'Top of the page' => [
                'title' => [
                    'label' => 'Heading',
                    'type' => 'text',
                    'default' => 'Partnerships That Support Practical Solutions',
                ],
                'intro' => [
                    'label' => 'Introduction',
                    'type' => 'paragraphs',
                    'default' => [
                        'Addressing health and development challenges requires the participation of communities, professionals, institutions and organisations with different forms of expertise and resources.',
                    ],
                ],
            ],
            'Work With Us' => [
                'work_title' => [
                    'label' => 'Heading',
                    'type' => 'text',
                    'default' => 'Collaborating for meaningful outcomes',
                ],
                'work_text' => [
                    'label' => 'Text',
                    'type' => 'paragraphs',
                    'default' => [
                        'CHICD welcomes collaboration with government agencies, healthcare institutions, academic institutions, research organisations, individuals, civil society groups, businesses, foundations and development partners.',
                        "We are interested in partnerships that respond to genuine needs, promote responsible practice and contribute to meaningful improvements in people's lives.",
                    ],
                ],
                'opportunities_title' => [
                    'label' => 'List: heading',
                    'type' => 'text',
                    'default' => 'Opportunities for collaboration may include',
                ],
                'opportunities' => [
                    'label' => 'List',
                    'type' => 'lines',
                    'default' => [
                        'Programme implementation',
                        'Research',
                        'Technical assistance',
                        'Training',
                        'Resource mobilisation',
                        'Community development initiatives',
                    ],
                ],
            ],
            'Our Partners' => [
                'partners_title' => [
                    'label' => 'Heading above the logos',
                    'type' => 'text',
                    'default' => 'Organisations we work with',
                ],
            ],
            'Types of partnership' => [
                'types' => [
                    'label' => 'Cards',
                    'type' => 'items',
                    'item' => 'card',
                    'fields' => [
                        'title' => [
                            'label' => 'Title',
                            'type' => 'text',
                        ],
                        'description' => [
                            'label' => 'Text',
                            'type' => 'long',
                        ],
                    ],
                    'fixed' => true,
                    'default' => [
                        [
                            'title' => 'Programme partnerships',
                            'description' => 'Collaborate on health innovation, research, education, community development and sustainable livelihood initiatives.',
                        ],
                        [
                            'title' => 'Research & Academic Collaboration',
                            'description' => 'Work with CHICD on community-based research, behavioural science, health innovation and evidence-informed interventions.',
                        ],
                        [
                            'title' => 'Corporate & Institutional Partnerships',
                            'description' => 'Support community initiatives through corporate social responsibility, technical assistance, sponsorship and institutional collaboration.',
                        ],
                    ],
                ],
            ],
            'Enquiry form' => [
                'enquiry_title' => [
                    'label' => 'Heading',
                    'type' => 'text',
                    'default' => 'Contact our partnerships team',
                ],
                'enquiry_text' => [
                    'label' => 'Text',
                    'type' => 'paragraphs',
                    'default' => [
                        'Have an idea, project or partnership opportunity? We would love to explore how we can work together to create meaningful community impact.',
                    ],
                ],
                'subjects' => [
                    'label' => 'Choices for "Type of partnership"',
                    'type' => 'lines',
                    'max_length' => 160,
                    'default' => [
                        'Programme partnership',
                        'Research & academic collaboration',
                        'Corporate & institutional partnership',
                        'Technical assistance or training',
                        'Something else',
                    ],
                ],
            ],
        ],
    ],
    'support' => [
        'label' => 'Get Involved: Support Our Programmes',
        'route' => 'get-involved.support',
        'sections' => [
            'Top of the page' => [
                'title' => [
                    'label' => 'Heading',
                    'type' => 'text',
                    'default' => 'Support a Programme',
                ],
                'intro' => [
                    'label' => 'Introduction',
                    'type' => 'paragraphs',
                    'default' => [
                        'Contribute to initiatives such as Show Up Ready to Learn (SURL) and the Safe Housing Programme. You can also make a difference by volunteering, contributing professional expertise or partnering with us.',
                    ],
                ],
            ],
            'Programmes' => [
                'programmes_title' => [
                    'label' => 'Heading',
                    'type' => 'text',
                    'default' => 'Where your support goes',
                ],
            ],
            'End of the page' => [
                'cta_title' => [
                    'label' => 'Heading',
                    'type' => 'text',
                    'default' => 'Not sure where to give?',
                ],
                'cta_text' => [
                    'label' => 'Text',
                    'type' => 'paragraphs',
                    'default' => [
                        'A general donation lets CHICD direct your support to where it is needed most across our programmes and community development initiatives.',
                    ],
                ],
            ],
        ],
    ],
    'policy_privacy' => [
        'label' => 'Policies: Privacy Policy',
        'route' => 'policies.privacy',
        'sections' => [
            'Top of the page' => [
                'title' => [
                    'label' => 'Heading',
                    'type' => 'text',
                    'default' => 'Privacy Policy',
                ],
                'intro' => [
                    'label' => 'Introduction',
                    'type' => 'long',
                    'default' => 'CHICD respects your privacy. This summary explains how we handle the personal information you share with us through this website.',
                ],
                'notice' => [
                    'label' => 'Note about the full policy',
                    'type' => 'long',
                    'hint' => 'The words "Policies & Accountability" become a link to that page.',
                    'default' => "This page is a summary. CHICD's full approved policy will be available to download on the Policies & Accountability page.",
                ],
            ],
            'The policy' => [
                'sections' => [
                    'label' => 'Sections',
                    'type' => 'items',
                    'item' => 'section',
                    'max' => 30,
                    'fields' => [
                        'heading' => [
                            'label' => 'Heading',
                            'type' => 'text',
                        ],
                        'paragraphs' => [
                            'label' => 'Text',
                            'type' => 'paragraphs',
                        ],
                    ],
                    'default' => [
                        [
                            'heading' => 'Information we collect',
                            'paragraphs' => [
                                'When you contact us, apply to volunteer, make a donation pledge, send a confidential enquiry or subscribe to updates, we collect the details you choose to provide, such as your name, contact details and message.',
                            ],
                        ],
                        [
                            'heading' => 'How we use it',
                            'paragraphs' => [
                                'We use your information only to respond to you, to manage your volunteering, partnership or donation, and, if you subscribe, to send you CHICD updates. We do not sell your personal information.',
                            ],
                        ],
                        [
                            'heading' => 'How we protect it',
                            'paragraphs' => [
                                'Enquiry details are stored in encrypted form and are only available to the staff responsible for responding. Confidential enquiries, including Safe Housing enquiries, receive particular care.',
                            ],
                        ],
                        [
                            'heading' => 'Your choices',
                            'paragraphs' => [
                                'You may ask us to tell you what information we hold about you, to correct it or to delete it, and you may unsubscribe from updates at any time by contacting us.',
                            ],
                        ],
                    ],
                ],
            ],
        ],
    ],
    'policy_safeguarding' => [
        'label' => 'Policies: Safeguarding Policy',
        'route' => 'policies.safeguarding',
        'sections' => [
            'Top of the page' => [
                'title' => [
                    'label' => 'Heading',
                    'type' => 'text',
                    'default' => 'Safeguarding Policy',
                ],
                'intro' => [
                    'label' => 'Introduction',
                    'type' => 'long',
                    'default' => 'CHICD is committed to the safety, dignity and well-being of every child, adult and community member we work with.',
                ],
                'notice' => [
                    'label' => 'Note about the full policy',
                    'type' => 'long',
                    'hint' => 'The words "Policies & Accountability" become a link to that page.',
                    'default' => "This page is a summary. CHICD's full approved policy will be available to download on the Policies & Accountability page.",
                ],
            ],
            'The policy' => [
                'sections' => [
                    'label' => 'Sections',
                    'type' => 'items',
                    'item' => 'section',
                    'max' => 30,
                    'fields' => [
                        'heading' => [
                            'label' => 'Heading',
                            'type' => 'text',
                        ],
                        'paragraphs' => [
                            'label' => 'Text',
                            'type' => 'paragraphs',
                        ],
                    ],
                    'default' => [
                        [
                            'heading' => 'Our commitment',
                            'paragraphs' => [
                                'Our approach places importance on respectful engagement, confidentiality, safeguarding and appropriate responses to individual and community needs.',
                                'Everyone who works with or on behalf of CHICD, including staff, volunteers, consultants and partners, is expected to uphold these standards.',
                            ],
                        ],
                        [
                            'heading' => 'Children and young people',
                            'paragraphs' => [
                                'Our education work, including Show Up Ready to Learn (SURL), is delivered with schools and communities in ways that protect children’s dignity, privacy and safety.',
                            ],
                        ],
                        [
                            'heading' => 'Vulnerable adults',
                            'paragraphs' => [
                                'The Safe Housing Programme is guided by respect for individual dignity, confidentiality, personal autonomy and responsible safeguarding. The residential facility’s location and residents’ personal information are not publicly disclosed.',
                            ],
                        ],
                        [
                            'heading' => 'Raising a concern',
                            'paragraphs' => [
                                'If you have a safeguarding concern about anyone connected with CHICD, please tell us through our Complaints & Feedback page. If someone is in immediate danger, call the national emergency number 112.',
                            ],
                        ],
                    ],
                ],
            ],
        ],
    ],
    'policy_terms' => [
        'label' => 'Policies: Terms of Use',
        'route' => 'policies.terms',
        'sections' => [
            'Top of the page' => [
                'title' => [
                    'label' => 'Heading',
                    'type' => 'text',
                    'default' => 'Terms of Use',
                ],
                'intro' => [
                    'label' => 'Introduction',
                    'type' => 'long',
                    'default' => 'These terms apply when you use the CHICD website.',
                ],
                'notice' => [
                    'label' => 'Note about the full policy',
                    'type' => 'long',
                    'hint' => 'The words "Policies & Accountability" become a link to that page.',
                    'default' => "This page is a summary. CHICD's full approved policy will be available to download on the Policies & Accountability page.",
                ],
            ],
            'The policy' => [
                'sections' => [
                    'label' => 'Sections',
                    'type' => 'items',
                    'item' => 'section',
                    'max' => 30,
                    'fields' => [
                        'heading' => [
                            'label' => 'Heading',
                            'type' => 'text',
                        ],
                        'paragraphs' => [
                            'label' => 'Text',
                            'type' => 'paragraphs',
                        ],
                    ],
                    'default' => [
                        [
                            'heading' => 'Using this website',
                            'paragraphs' => [
                                'This website provides information about CHICD and its work. Please use it lawfully and do not attempt to disrupt it or access areas that are not intended for the public.',
                            ],
                        ],
                        [
                            'heading' => 'Content',
                            'paragraphs' => [
                                'Unless otherwise stated, the content on this website belongs to CHICD. You may share it for non-commercial purposes with appropriate credit to CHICD.',
                            ],
                        ],
                        [
                            'heading' => 'Accuracy',
                            'paragraphs' => [
                                'We work to keep information accurate and up to date, but it is provided for general information and may change as our programmes develop.',
                            ],
                        ],
                    ],
                ],
            ],
        ],
    ],
];
